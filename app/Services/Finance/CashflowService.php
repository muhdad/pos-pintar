<?php

namespace App\Services\Finance;

use App\Models\Cashflow;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CashflowService
{
    public const LIVE_CUTOFF_DATE = '2026-11-30';

    /**
     * Periode akuntansi selalu dimulai tanggal 1 dan berganti bulan tiap tanggal 1.
     */
    public static function resolvePeriodMonthForDate(Carbon $date): string
    {
        return $date->format('Y-m');
    }

    /**
     * Rentang tanggal awal & akhir periode bulan (Tanggal 1 s/d akhir bulan).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolvePeriodBounds(string $periodMonth): array
    {
        $start = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth()->startOfDay();
        $end = (clone $start)->endOfMonth()->endOfDay();

        return [$start, $end];
    }

    /**
     * Klasifikasikan akun mutasi kas ke 2 rekening utama:
     * - BCA (Modal Awal, Topup BCA, & Belanja Restock)
     * - MANDIRI (Omset Penjualan, Bayar Gaji, Operasional, & Split Pemilik)
     */
    public static function resolveEffectiveAccount(?string $sourceAccount, ?string $category = null): string
    {
        $account = strtoupper((string) ($sourceAccount ?? ''));
        $cat = strtoupper((string) ($category ?? ''));

        if ($account === 'BCA') {
            return 'BCA';
        }
        if ($account === 'MANDIRI') {
            return 'MANDIRI';
        }

        // Pemetaan data lama (CASH_DRAWER / PETTY_CASH / BANK_ACCOUNT) agar sinkron dengan aturan 2 rekening
        if (in_array($cat, ['RESTOCK_PURCHASE', 'CAPITAL_IN', 'CAPITAL_INJECTION', 'TOPUP_BCA'], true)) {
            return 'BCA';
        }

        return 'MANDIRI';
    }

    /**
     * Hitung ringkasan kas berbasis Modal Awal, Omset Hari Ini (Gross), Restock Hari Ini,
     * Bayar Gaji, dan Nett vs Gross serta distribusi persentase Pie Chart.
     */
    public function getTurnoverMetrics(string $outletId, ?string $date = null): array
    {
        $today = $date ? Carbon::parse($date) : Carbon::today();
        $todayStr = $today->toDateString();

        // 1. Modal Awal Hari Ini (Setoran Modal / Capital Inflow)
        $todayModalAwal = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', $todayStr)
            ->where('type', 'INFLOW')
            ->whereIn('category', ['CAPITAL_IN', 'CAPITAL_INJECTION'])
            ->sum('amount');

        // 2. Omset Hari Ini (Gross POS Sales Cash vs Non-Cash)
        $omzetHariIni = (float) Order::where('outlet_id', $outletId)
            ->whereDate('created_at', $todayStr)
            ->whereIn('status', ['PAID', 'COMPLETED', 'paid'])
            ->sum('final_amount');

        $omzetHariIniNonCash = (float) Order::where('outlet_id', $outletId)
            ->whereDate('created_at', $todayStr)
            ->whereIn('status', ['PAID', 'COMPLETED', 'paid'])
            ->whereHas('payments', fn ($q) => $q->where('method', '!=', 'CASH'))
            ->whereDoesntHave('payments', fn ($q) => $q->where('method', 'CASH'))
            ->sum('final_amount');

        $omzetHariIniCash = max(0, $omzetHariIni - $omzetHariIniNonCash);

        // Pemasukan Manual Non-Modal Hari Ini (Setoran Tunai Manual / Lain-lain)
        $todayOtherManualIncome = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', $todayStr)
            ->where('type', 'INFLOW')
            ->whereNotIn('category', ['CAPITAL_IN', 'CAPITAL_INJECTION'])
            ->sum('amount');

        $todayManualIncome = $todayModalAwal + $todayOtherManualIncome;

        // 3. Pengeluaran Hari Ini (Restock dari BCA, Gaji & Operasional dari Mandiri)
        $todayOutflows = Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', $todayStr)
            ->where('type', 'OUTFLOW')
            ->get();

        $todayRestock = (float) $todayOutflows->where('category', 'RESTOCK_PURCHASE')->sum('amount');
        $todaySalary = (float) $todayOutflows->where('category', 'SALARY')->sum('amount');
        $todayTopupBca = (float) $todayOutflows->where('category', 'TOPUP_BCA')->sum('amount');
        $todayOperational = (float) $todayOutflows->whereIn('category', ['OPERATIONAL', 'PETTY_CASH', 'RENT_UTILITIES'])->sum('amount');
        $todayOtherExpense = (float) $todayOutflows->whereNotIn('category', ['RESTOCK_PURCHASE', 'SALARY', 'TOPUP_BCA', 'OPERATIONAL', 'PETTY_CASH', 'RENT_UTILITIES', 'OWNER_WITHDRAWAL'])->sum('amount');

        // Pengurang Nett Mandiri = Gaji + Operasional + Topup ke BCA (tidak termasuk belanja restock BCA & prive split)
        $todayMandiriExpense = $todaySalary + $todayTopupBca + $todayOperational + $todayOtherExpense;
        $totalTodayExpense = $todayRestock + $todayMandiriExpense;

        // TOTAL UANG MASUK HARI INI
        $totalTodayInflow = $todayModalAwal + $omzetHariIni + $todayOtherManualIncome;
        $totalTodayOutflow = $totalTodayExpense;

        // Gross vs Nett Hari Ini (di Rekening Mandiri)
        $grossToday = $omzetHariIni;
        $nettToday = $omzetHariIni - $todayMandiriExpense;
        $netBalanceToday = $totalTodayInflow - $totalTodayOutflow;
        $rasioBelanjaHariIni = $totalTodayInflow > 0 ? round(($totalTodayOutflow / $totalTodayInflow) * 100, 1) : 0;

        // 4. Akumulasi Bulan Berjalan (Mulai Tanggal 1 s/d Tanggal Terpilih)
        $periodMonth = self::resolvePeriodMonthForDate($today);
        [$startOfMonth] = self::resolvePeriodBounds($periodMonth);
        $monthRevenue = (float) Order::where('outlet_id', $outletId)
            ->whereBetween('created_at', [$startOfMonth->copy()->startOfDay(), $today->copy()->endOfDay()])
            ->whereIn('status', ['PAID', 'COMPLETED', 'paid'])
            ->sum('final_amount');

        $monthModalAwal = (float) Cashflow::where('outlet_id', $outletId)
            ->whereBetween('transaction_date', [$startOfMonth->toDateString(), $todayStr])
            ->where('type', 'INFLOW')
            ->whereIn('category', ['CAPITAL_IN', 'CAPITAL_INJECTION'])
            ->sum('amount');

        $monthManualIncome = (float) Cashflow::where('outlet_id', $outletId)
            ->whereBetween('transaction_date', [$startOfMonth->toDateString(), $todayStr])
            ->where('type', 'INFLOW')
            ->sum('amount');

        $totalMonthInflow = $monthRevenue + $monthManualIncome;

        $monthOutflows = Cashflow::where('outlet_id', $outletId)
            ->whereBetween('transaction_date', [$startOfMonth->toDateString(), $todayStr])
            ->where('type', 'OUTFLOW')
            ->get();

        $monthRestock = (float) $monthOutflows->where('category', 'RESTOCK_PURCHASE')->sum('amount');
        $monthSalary = (float) $monthOutflows->where('category', 'SALARY')->sum('amount');
        $monthTopupBca = (float) $monthOutflows->where('category', 'TOPUP_BCA')->sum('amount');
        $monthExpense = (float) $monthOutflows->where('category', '!=', 'OWNER_WITHDRAWAL')->sum('amount');
        $monthMandiriExpense = (float) $monthOutflows->filter(function ($cf) {
            return self::resolveEffectiveAccount($cf->source_account, $cf->category) === 'MANDIRI'
                && $cf->category !== 'OWNER_WITHDRAWAL';
        })->sum('amount');

        $monthOperationalOther = max(0, $monthMandiriExpense - $monthSalary);
        $monthNett = $monthRevenue - $monthMandiriExpense;
        $monthNetBalance = $totalMonthInflow - $monthExpense;
        $retainedMonthlyFund = max(0, $monthNetBalance);

        // 5. Data Persentase Pie Chart (Distribusi Dana Hari Ini: Modal Awal + Omset)
        $baseTotalPie = $totalTodayInflow > 0 ? $totalTodayInflow : ($totalTodayExpense > 0 ? $totalTodayExpense : 1);

        $pctRestock = $baseTotalPie > 0 ? round(($todayRestock / $baseTotalPie) * 100, 1) : 0;
        $pctSalary = $baseTotalPie > 0 ? round(($todaySalary / $baseTotalPie) * 100, 1) : 0;
        $pctOperational = $baseTotalPie > 0 ? round((($todayOperational + $todayOtherExpense) / $baseTotalPie) * 100, 1) : 0;
        $pctRetained = max(0, round(100 - ($pctRestock + $pctSalary + $pctOperational), 1));

        // SVG Donut Calculation parameters (circumference 314.16 for r=50)
        $circumference = 314.16;
        $strokeRestock = ($pctRestock / 100) * $circumference;
        $strokeSalary = ($pctSalary / 100) * $circumference;
        $strokeOperational = ($pctOperational / 100) * $circumference;
        $strokeRetained = ($pctRetained / 100) * $circumference;

        return [
            'today_date' => $today->translatedFormat('d M Y'),
            // Modal Awal & Pemasukan Hari Ini
            'today_modal_awal' => $todayModalAwal,
            'today_other_manual_income' => $todayOtherManualIncome,
            'today_manual_income' => $todayManualIncome,
            'omzet_hari_ini' => $omzetHariIni,
            'omzet_hari_ini_cash' => $omzetHariIniCash,
            'omzet_hari_ini_non_cash' => $omzetHariIniNonCash,
            'total_today_inflow' => $totalTodayInflow,
            // Pengeluaran Hari Ini
            'today_restock' => $todayRestock,
            'today_salary' => $todaySalary,
            'today_operational' => $todayOperational,
            'today_other_expense' => $todayOtherExpense,
            'total_today_expense' => $totalTodayExpense,
            'total_today_outflow' => $totalTodayOutflow,
            'rasio_belanja_hari_ini' => $rasioBelanjaHariIni,
            // Nett & Gross Hari Ini
            'gross_today' => $grossToday,
            'nett_today' => $nettToday,
            'net_balance_today' => $netBalanceToday,
            // Akumulasi Bulanan
            'month_modal_awal' => $monthModalAwal,
            'month_revenue' => $monthRevenue,
            'month_manual_income' => $monthManualIncome,
            'total_month_inflow' => $totalMonthInflow,
            'month_restock' => $monthRestock,
            'month_salary' => $monthSalary,
            'month_operational_other' => $monthOperationalOther,
            'month_expense' => $monthExpense,
            'month_nett' => $monthNett,
            'month_net_balance' => $monthNetBalance,
            'retained_monthly_fund' => $retainedMonthlyFund,
            // Pastel Color Palette
            'pie_chart' => [
                'restock' => [
                    'label' => 'Restock Hari Ini',
                    'amount' => $todayRestock,
                    'percentage' => $pctRestock,
                    'color' => '#38BDF8',
                    'stroke_length' => $strokeRestock,
                    'stroke_offset' => 0,
                ],
                'salary' => [
                    'label' => 'Bayar Gaji Hari Ini',
                    'amount' => $todaySalary,
                    'percentage' => $pctSalary,
                    'color' => '#FBBF24',
                    'stroke_length' => $strokeSalary,
                    'stroke_offset' => -$strokeRestock,
                ],
                'operational' => [
                    'label' => 'Operasional & Lainnya',
                    'amount' => $todayOperational + $todayOtherExpense,
                    'percentage' => $pctOperational,
                    'color' => '#FB7185',
                    'stroke_length' => $strokeOperational,
                    'stroke_offset' => -($strokeRestock + $strokeSalary),
                ],
                'retained' => [
                    'label' => 'Sisa Kas (Modal + Omset)',
                    'amount' => max(0, $netBalanceToday),
                    'percentage' => $pctRetained,
                    'color' => '#34D399',
                    'stroke_length' => $strokeRetained,
                    'stroke_offset' => -($strokeRestock + $strokeSalary + $strokeOperational),
                ],
                'circumference' => $circumference,
            ],
        ];
    }

    /**
     * Hitung Saldo 2 Rekening Utama:
     * 1) Rekening BCA (Modal Awal + Topup BCA - Belanja & Restock)
     * 2) Rekening Mandiri (Semua Omset Penjualan - Gaji Dibayar - Operasional - Topup ke BCA - Prive Split)
     * Mulai tanggal cutoff live (30 Nov 2026) agar topup 30 Nov tetap terhitung & data tes lama terabaikan.
     */
    public function getAccountAndCapitalSummary(string $outletId): array
    {
        $cutoffDateStr = self::LIVE_CUTOFF_DATE;
        $cutoffStart = Carbon::parse($cutoffDateStr)->startOfDay();

        // 1. Seluruh Mutasi Cashflow sejak cutoff live (30 Nov 2026)
        $allCashflows = Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', '>=', $cutoffDateStr)
            ->with('user')
            ->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Modal & Topup ke BCA (Lintas tanggal/bulan sehingga suntik modal tgl 30 tetap tersimpan)
        $modalRecords = $allCashflows->filter(function ($cf) {
            return $cf->type === 'INFLOW'
                && in_array($cf->category, ['CAPITAL_IN', 'CAPITAL_INJECTION', 'TOPUP_BCA'], true)
                && self::resolveEffectiveAccount($cf->source_account, $cf->category) === 'BCA';
        });

        $modalCapitalOnly = (float) $modalRecords->whereIn('category', ['CAPITAL_IN', 'CAPITAL_INJECTION'])->sum('amount');
        $modalTopupFromMandiri = (float) $modalRecords->where('category', 'TOPUP_BCA')->sum('amount');
        $modalTotalAllTime = $modalCapitalOnly + $modalTopupFromMandiri;
        $modalToday = (float) $modalRecords
            ->filter(fn ($cf) => $cf->transaction_date?->toDateString() === Carbon::today()->toDateString())
            ->sum('amount');

        // 2. Seluruh Omset Penjualan POS sejak cutoff live -> Masuk Rekening Mandiri
        $mandiriPosSales = (float) Order::where('outlet_id', $outletId)
            ->where('created_at', '>=', $cutoffStart)
            ->whereIn('status', ['PAID', 'COMPLETED', 'paid'])
            ->sum('final_amount');

        // 3. Rekening BCA: Masuk (Modal + Topup BCA + inflow BCA lain) - Keluar (Restock + outflow BCA lain)
        $bcaInflowOther = (float) $allCashflows->filter(function ($cf) {
            return $cf->type === 'INFLOW'
                && self::resolveEffectiveAccount($cf->source_account, $cf->category) === 'BCA'
                && ! in_array($cf->category, ['CAPITAL_IN', 'CAPITAL_INJECTION', 'TOPUP_BCA'], true);
        })->sum('amount');

        $bcaTotalInflow = $modalTotalAllTime + $bcaInflowOther;
        $bcaOutflowTotal = (float) $allCashflows->filter(function ($cf) {
            return $cf->type === 'OUTFLOW'
                && self::resolveEffectiveAccount($cf->source_account, $cf->category) === 'BCA';
        })->sum('amount');

        $bcaBalance = $bcaTotalInflow - $bcaOutflowTotal;

        // 4. Rekening Mandiri: Masuk (Omset POS + inflow Mandiri) - Keluar (Gaji + Operasional + Topup ke BCA + Prive/Split)
        $mandiriInflowManual = (float) $allCashflows->filter(function ($cf) {
            return $cf->type === 'INFLOW'
                && self::resolveEffectiveAccount($cf->source_account, $cf->category) === 'MANDIRI';
        })->sum('amount');

        $mandiriOutflows = $allCashflows->filter(function ($cf) {
            return $cf->type === 'OUTFLOW'
                && self::resolveEffectiveAccount($cf->source_account, $cf->category) === 'MANDIRI';
        });

        $mandiriSalaryOut = (float) $mandiriOutflows->where('category', 'SALARY')->sum('amount');
        $mandiriTopupBcaOut = (float) $mandiriOutflows->where('category', 'TOPUP_BCA')->sum('amount');
        $mandiriWithdrawalOut = (float) $mandiriOutflows->where('category', 'OWNER_WITHDRAWAL')->sum('amount');
        $mandiriOperationalOut = (float) $mandiriOutflows
            ->whereNotIn('category', ['SALARY', 'TOPUP_BCA', 'OWNER_WITHDRAWAL'])
            ->sum('amount');

        $mandiriOutflowTotal = $mandiriSalaryOut + $mandiriTopupBcaOut + $mandiriWithdrawalOut + $mandiriOperationalOut;
        $mandiriBalance = ($mandiriPosSales + $mandiriInflowManual) - $mandiriOutflowTotal;
        $totalAllAccounts = $bcaBalance + $mandiriBalance;

        return [
            'cutoff_date' => $cutoffDateStr,
            'modal' => [
                'total' => $modalTotalAllTime,
                'capital_only' => $modalCapitalOnly,
                'topup_from_mandiri' => $modalTopupFromMandiri,
                'today' => $modalToday,
                'history' => $modalRecords->take(15)->values(),
            ],
            'balances' => [
                'bca' => $bcaBalance,
                'bca_modal_in' => $modalCapitalOnly,
                'bca_topup_in' => $modalTopupFromMandiri,
                'bca_other_in' => $bcaInflowOther,
                'bca_outflow' => $bcaOutflowTotal,
                'mandiri' => $mandiriBalance,
                'mandiri_pos_sales' => $mandiriPosSales,
                'mandiri_inflow_manual' => $mandiriInflowManual,
                'mandiri_salary_out' => $mandiriSalaryOut,
                'mandiri_operational_out' => $mandiriOperationalOut,
                'mandiri_topup_bca_out' => $mandiriTopupBcaOut,
                'mandiri_withdrawal_out' => $mandiriWithdrawalOut,
                'mandiri_outflow' => $mandiriOutflowTotal,
                'total' => $totalAllAccounts,
            ],
        ];
    }

    /**
     * Transfer internal dari Rekening Mandiri (Omset) ke Rekening BCA (Modal & Belanja Restock).
     *
     * @return array{outflow: Cashflow, inflow: Cashflow}
     */
    public function transferMandiriToBca(string $tenantId, string $outletId, ?int $userId, array $data): array
    {
        return DB::transaction(function () use ($tenantId, $outletId, $userId, $data) {
            $amount = (float) $data['amount'];
            $date = $data['transaction_date'] ?? Carbon::today()->toDateString();
            $note = trim((string) ($data['description'] ?? 'Topup modal belanja BCA dari omset Mandiri'));
            $refId = 'TOPUP-' . Str::upper(Str::random(10));

            $outflow = Cashflow::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $outletId,
                'user_id' => $userId,
                'type' => 'OUTFLOW',
                'category' => 'TOPUP_BCA',
                'amount' => $amount,
                'source_account' => 'MANDIRI',
                'transaction_date' => $date,
                'reference_id' => $refId,
                'description' => 'Topup ke BCA: ' . $note,
                'is_h_minus_one_deduction' => false,
            ]);

            $inflow = Cashflow::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $outletId,
                'user_id' => $userId,
                'type' => 'INFLOW',
                'category' => 'TOPUP_BCA',
                'amount' => $amount,
                'source_account' => 'BCA',
                'transaction_date' => $date,
                'reference_id' => $refId,
                'description' => 'Topup dari Mandiri: ' . $note,
                'is_h_minus_one_deduction' => false,
            ]);

            return ['outflow' => $outflow, 'inflow' => $inflow];
        });
    }

    /**
     * Catat Pengeluaran Kas (Outflow).
     */
    public function recordExpense(string $tenantId, string $outletId, ?int $userId, array $data): Cashflow
    {
        return DB::transaction(function () use ($tenantId, $outletId, $userId, $data) {
            return Cashflow::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $outletId,
                'user_id' => $userId,
                'type' => 'OUTFLOW',
                'category' => $data['category'] ?? 'OPERATIONAL',
                'amount' => (float) $data['amount'],
                'source_account' => $data['source_account'] ?? 'CASH_DRAWER',
                'transaction_date' => $data['transaction_date'] ?? Carbon::today()->toDateString(),
                'reference_id' => $data['reference_id'] ?? null,
                'description' => $data['description'],
                'receipt_image_path' => $data['receipt_image_path'] ?? null,
                'is_h_minus_one_deduction' => $data['is_h_minus_one_deduction'] ?? false,
            ]);
        });
    }

    /**
     * Catat Pemasukan Kas Manual (Inflow: Setoran Modal, Penyesuaian Kas, dll.).
     */
    public function recordIncome(string $tenantId, string $outletId, ?int $userId, array $data): Cashflow
    {
        return DB::transaction(function () use ($tenantId, $outletId, $userId, $data) {
            return Cashflow::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $outletId,
                'user_id' => $userId,
                'type' => 'INFLOW',
                'category' => $data['category'] ?? 'CAPITAL_IN',
                'amount' => (float) $data['amount'],
                'source_account' => $data['source_account'] ?? 'CASH_DRAWER',
                'transaction_date' => $data['transaction_date'] ?? Carbon::today()->toDateString(),
                'reference_id' => $data['reference_id'] ?? null,
                'description' => $data['description'],
                'receipt_image_path' => $data['receipt_image_path'] ?? null,
                'is_h_minus_one_deduction' => false,
            ]);
        });
    }

    /**
     * Ambil Riwayat Mutasi Kas dengan Filter & Pagination.
     */
    public function getMutationList(string $outletId, array $filters = []): LengthAwarePaginator
    {
        $query = Cashflow::with('user')
            ->where('outlet_id', $outletId);

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $query->whereBetween('transaction_date', [$filters['start_date'], $filters['end_date']]);
        } elseif (! empty($filters['date'])) {
            $query->whereDate('transaction_date', $filters['date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('reference_id', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(15);
    }
}

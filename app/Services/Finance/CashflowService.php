<?php

namespace App\Services\Finance;

use App\Models\Cashflow;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CashflowService
{
    public const LIVE_CUTOFF_DATE = '2026-11-30';

    /**
     * Tentukan periode bulan akuntansi untuk sebuah tanggal.
     * Khusus pembukaan Desember 2026 dimulai sejak 30 November 2026.
     */
    public static function resolvePeriodMonthForDate(Carbon $date): string
    {
        if ($date->toDateString() === self::LIVE_CUTOFF_DATE) {
            return '2026-12';
        }

        return $date->format('Y-m');
    }

    /**
     * Tentukan rentang tanggal awal & akhir periode bulan.
     * Khusus Desember 2026 menarik data mulai 30 November 2026 s/d 31 Desember 2026.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolvePeriodBounds(string $periodMonth): array
    {
        if ($periodMonth === '2026-12') {
            return [
                Carbon::parse('2026-11-30')->startOfDay(),
                Carbon::parse('2026-12-31')->endOfDay(),
            ];
        }

        if ($periodMonth === '2026-11') {
            return [
                Carbon::parse('2026-11-01')->startOfDay(),
                Carbon::parse('2026-11-29')->endOfDay(),
            ];
        }

        $start = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth()->startOfDay();
        $end = (clone $start)->endOfMonth()->endOfDay();

        return [$start, $end];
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

        $omzetHariIniCash = (float) Order::where('outlet_id', $outletId)
            ->whereDate('created_at', $todayStr)
            ->whereIn('status', ['PAID', 'COMPLETED', 'paid'])
            ->whereHas('payments', fn ($q) => $q->where('method', 'CASH'))
            ->sum('final_amount');

        $omzetHariIniNonCash = max(0, $omzetHariIni - $omzetHariIniCash);

        // Pemasukan Manual Non-Modal Hari Ini (Setoran Tunai Manual / Lain-lain)
        $todayOtherManualIncome = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', $todayStr)
            ->where('type', 'INFLOW')
            ->whereNotIn('category', ['CAPITAL_IN', 'CAPITAL_INJECTION'])
            ->sum('amount');

        $todayManualIncome = $todayModalAwal + $todayOtherManualIncome;

        // 3. Pengeluaran Hari Ini (Restock, Bayar Gaji, & Operasional)
        $todayRestock = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', $todayStr)
            ->where('type', 'OUTFLOW')
            ->where('category', 'RESTOCK_PURCHASE')
            ->sum('amount');

        $todaySalary = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', $todayStr)
            ->where('type', 'OUTFLOW')
            ->where('category', 'SALARY')
            ->sum('amount');

        $todayOperational = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', $todayStr)
            ->where('type', 'OUTFLOW')
            ->whereIn('category', ['OPERATIONAL', 'PETTY_CASH'])
            ->sum('amount');

        $todayOtherExpense = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', $todayStr)
            ->where('type', 'OUTFLOW')
            ->whereNotIn('category', ['RESTOCK_PURCHASE', 'SALARY', 'OPERATIONAL', 'PETTY_CASH'])
            ->sum('amount');

        $totalTodayExpense = $todayRestock + $todaySalary + $todayOperational + $todayOtherExpense;

        // TOTAL UANG MASUK HARI INI (Modal Awal + Omset Hari Ini + Pemasukan Manual Lain)
        $totalTodayInflow = $todayModalAwal + $omzetHariIni + $todayOtherManualIncome;
        $totalTodayOutflow = $totalTodayExpense;

        // Gross vs Nett Hari Ini & Sisa Kas (Modal Awal + Nett)
        $grossToday = $omzetHariIni;
        $nettToday = $omzetHariIni - $totalTodayExpense;
        $netBalanceToday = $totalTodayInflow - $totalTodayOutflow;
        $rasioBelanjaHariIni = $totalTodayInflow > 0 ? round(($totalTodayOutflow / $totalTodayInflow) * 100, 1) : 0;

        // 4. Akumulasi Bulan Berjalan (Khusus Desember 2026 dimulai sejak 30 Nov 2026)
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

        $monthRestock = (float) Cashflow::where('outlet_id', $outletId)
            ->whereBetween('transaction_date', [$startOfMonth->toDateString(), $todayStr])
            ->where('type', 'OUTFLOW')
            ->where('category', 'RESTOCK_PURCHASE')
            ->sum('amount');

        $monthSalary = (float) Cashflow::where('outlet_id', $outletId)
            ->whereBetween('transaction_date', [$startOfMonth->toDateString(), $todayStr])
            ->where('type', 'OUTFLOW')
            ->where('category', 'SALARY')
            ->sum('amount');

        $monthExpense = (float) Cashflow::where('outlet_id', $outletId)
            ->whereBetween('transaction_date', [$startOfMonth->toDateString(), $todayStr])
            ->where('type', 'OUTFLOW')
            ->sum('amount');

        $monthOperationalOther = max(0, $monthExpense - $monthRestock - $monthSalary);
        $monthNett = $monthRevenue - $monthExpense;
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
     * Hitung Saldo Keseluruhan per Akun (Rekening Bank vs Cash di Kasir) serta
     * Total Modal Keseluruhan mulai tanggal cutoff live (30 Nov 2026) agar transaksi tes lama tidak ikut tertarik.
     */
    public function getAccountAndCapitalSummary(string $outletId): array
    {
        $cutoffDateStr = self::LIVE_CUTOFF_DATE;
        $cutoffStart = Carbon::parse($cutoffDateStr)->startOfDay();

        // 1. Total Modal Keseluruhan sejak cutoff live (30 Nov 2026 dst.)
        $modalBase = Cashflow::where('outlet_id', $outletId)
            ->where('type', 'INFLOW')
            ->whereIn('category', ['CAPITAL_IN', 'CAPITAL_INJECTION'])
            ->whereDate('transaction_date', '>=', $cutoffDateStr);

        $modalTotalAllTime = (float) (clone $modalBase)->sum('amount');
        $modalCashDrawer = (float) (clone $modalBase)->where('source_account', 'CASH_DRAWER')->sum('amount');
        $modalBankAccount = (float) (clone $modalBase)->where('source_account', 'BANK_ACCOUNT')->sum('amount');
        $modalPettyCash = (float) (clone $modalBase)->where('source_account', 'PETTY_CASH')->sum('amount');
        $modalToday = (float) (clone $modalBase)->whereDate('transaction_date', Carbon::today()->toDateString())->sum('amount');

        $modalHistory = (clone $modalBase)
            ->with('user')
            ->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(15)
            ->get();

        // 2. Total Penjualan POS sejak cutoff live (Tunai -> Laci Kasir, Non-Tunai/QRIS -> Rekening Bank)
        $totalPosSales = (float) Order::where('outlet_id', $outletId)
            ->where('created_at', '>=', $cutoffStart)
            ->whereIn('status', ['PAID', 'COMPLETED', 'paid'])
            ->sum('final_amount');

        $bankOnlyPosSales = (float) Order::where('outlet_id', $outletId)
            ->where('created_at', '>=', $cutoffStart)
            ->whereIn('status', ['PAID', 'COMPLETED', 'paid'])
            ->whereHas('payments', fn ($q) => $q->where('method', '!=', 'CASH'))
            ->whereDoesntHave('payments', fn ($q) => $q->where('method', 'CASH'))
            ->sum('final_amount');

        $mixedBankPosSales = 0.0;
        $mixedOrders = Order::where('outlet_id', $outletId)
            ->where('created_at', '>=', $cutoffStart)
            ->whereIn('status', ['PAID', 'COMPLETED', 'paid'])
            ->whereHas('payments', fn ($q) => $q->where('method', 'CASH'))
            ->whereHas('payments', fn ($q) => $q->where('method', '!=', 'CASH'))
            ->with('payments')
            ->get();

        foreach ($mixedOrders as $ord) {
            $nonCashPortion = (float) $ord->payments->where('method', '!=', 'CASH')->sum('amount');
            $mixedBankPosSales += min((float) $ord->final_amount, $nonCashPortion);
        }

        $bankPosSales = $bankOnlyPosSales + $mixedBankPosSales;
        $cashPosSales = max(0.0, $totalPosSales - $bankPosSales);

        // 3. Mutasi Cashflow per Akun Kas sejak cutoff live (30 Nov 2026)
        $inflowCashDrawer = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', '>=', $cutoffDateStr)
            ->where('type', 'INFLOW')
            ->where('source_account', 'CASH_DRAWER')
            ->sum('amount');
        $outflowCashDrawer = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', '>=', $cutoffDateStr)
            ->where('type', 'OUTFLOW')
            ->where('source_account', 'CASH_DRAWER')
            ->sum('amount');

        $inflowPettyCash = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', '>=', $cutoffDateStr)
            ->where('type', 'INFLOW')
            ->where('source_account', 'PETTY_CASH')
            ->sum('amount');
        $outflowPettyCash = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', '>=', $cutoffDateStr)
            ->where('type', 'OUTFLOW')
            ->where('source_account', 'PETTY_CASH')
            ->sum('amount');

        $inflowBank = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', '>=', $cutoffDateStr)
            ->where('type', 'INFLOW')
            ->where('source_account', 'BANK_ACCOUNT')
            ->sum('amount');
        $outflowBank = (float) Cashflow::where('outlet_id', $outletId)
            ->whereDate('transaction_date', '>=', $cutoffDateStr)
            ->where('type', 'OUTFLOW')
            ->where('source_account', 'BANK_ACCOUNT')
            ->sum('amount');

        $cashDrawerBalance = ($inflowCashDrawer + $cashPosSales) - $outflowCashDrawer;
        $pettyCashBalance = $inflowPettyCash - $outflowPettyCash;
        $cashKasirBalance = $cashDrawerBalance + $pettyCashBalance;
        $bankBalance = ($inflowBank + $bankPosSales) - $outflowBank;
        $totalAllAccounts = $cashKasirBalance + $bankBalance;

        return [
            'cutoff_date' => $cutoffDateStr,
            'modal' => [
                'total' => $modalTotalAllTime,
                'today' => $modalToday,
                'cash_drawer' => $modalCashDrawer,
                'bank_account' => $modalBankAccount,
                'petty_cash' => $modalPettyCash,
                'history' => $modalHistory,
            ],
            'balances' => [
                'bank_account' => $bankBalance,
                'bank_inflow_manual' => $inflowBank,
                'bank_pos_sales' => $bankPosSales,
                'bank_outflow' => $outflowBank,
                'cash_kasir' => $cashKasirBalance,
                'cash_drawer' => $cashDrawerBalance,
                'petty_cash' => $pettyCashBalance,
                'cash_inflow_manual' => $inflowCashDrawer + $inflowPettyCash,
                'cash_pos_sales' => $cashPosSales,
                'cash_outflow' => $outflowCashDrawer + $outflowPettyCash,
                'total' => $totalAllAccounts,
                'pos_cash_all_time' => $cashPosSales,
                'pos_bank_all_time' => $bankPosSales,
            ],
        ];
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

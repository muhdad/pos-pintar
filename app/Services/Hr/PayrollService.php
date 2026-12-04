<?php

namespace App\Services\Hr;

use App\Models\Cashflow;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeePayroll;
use App\Models\Order;
use App\Services\Finance\CashflowService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PayrollService
{
    /**
     * Pastikan tabel karyawan & penggajian sudah ada di database.
     * Berguna saat deploy via Git webhook di shared hosting (misal Hostinger) tanpa menjalankan CLI migrate.
     */
    public function ensureTablesExist(): bool
    {
        if (
            Schema::hasTable('employees')
            && Schema::hasTable('employee_payrolls')
            && Schema::hasTable('employee_attendances')
        ) {
            return true;
        }

        try {
            Artisan::call('migrate', [
                '--path' => 'database/migrations/2026_11_29_000001_create_employees_and_payrolls_tables.php',
                '--force' => true,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal auto-migrate tabel karyawan: ' . $e->getMessage());
        }

        return Schema::hasTable('employees')
            && Schema::hasTable('employee_payrolls')
            && Schema::hasTable('employee_attendances');
    }

    /**
     * Pastikan setiap karyawan aktif memiliki baris payroll pada bulan periode tertentu (YYYY-MM).
     */
    public function ensureMonthlyPayrolls(string $tenantId, string $outletId, string $periodMonth): void
    {
        if (! $this->ensureTablesExist()) {
            return;
        }

        $employees = Employee::where('outlet_id', $outletId)
            ->where('is_active', true)
            ->get();

        foreach ($employees as $employee) {
            EmployeePayroll::firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'period_month' => $periodMonth,
                ],
                [
                    'tenant_id' => $tenantId,
                    'outlet_id' => $outletId,
                    'daily_rate' => $employee->daily_rate,
                    'days_worked' => 0,
                    'bonus' => 0,
                    'deduction' => 0,
                    'total_salary' => 0,
                    'status' => 'UNPAID',
                ]
            );
        }
    }

    /**
     * Hitung ringkasan keuangan bulanan lengkap (Omset - Restock - Operasional - Gaji Karyawan)
     * dan bagi hasil pemilik usaha (Split Bill).
     */
    public function getMonthlyFinancialSummary(string $tenantId, string $outletId, string $periodMonth): array
    {
        $this->ensureMonthlyPayrolls($tenantId, $outletId, $periodMonth);

        $periodDisplay = Carbon::createFromFormat('Y-m', $periodMonth);
        [$periodStart, $periodEnd] = CashflowService::resolvePeriodBounds($periodMonth);

        // 1. Omset Kotor Bulan Ini (Masuk Rekening Mandiri)
        $monthRevenue = (float) Order::where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$periodStart->copy()->startOfDay(), $periodEnd->copy()->endOfDay()])
            ->whereIn('status', ['PAID', 'paid', 'COMPLETED'])
            ->sum('final_amount');

        // 2. Total Pengeluaran Restock Bahan Bulan Ini (Memotong Rekening Mandiri)
        $monthOutflows = Cashflow::where('outlet_id', $outletId)
            ->whereBetween('transaction_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->where('type', 'OUTFLOW')
            ->where('category', '!=', 'TOPUP_BCA')
            ->get();

        $monthRestockExpense = (float) $monthOutflows
            ->where('category', 'RESTOCK_PURCHASE')
            ->sum('amount');

        // 3. Pengeluaran Operasional Mandiri (exclude RESTOCK_PURCHASE, PAYROLL-*, TOPUP_BCA, & OWNER_WITHDRAWAL)
        $monthOperationalExpense = (float) $monthOutflows
            ->filter(function ($cf) {
                if (! empty($cf->reference_id) && str_starts_with((string) $cf->reference_id, 'PAYROLL-')) {
                    return false;
                }
                if (in_array($cf->category, ['RESTOCK_PURCHASE', 'OWNER_WITHDRAWAL', 'TOPUP_BCA'], true)) {
                    return false;
                }

                return true;
            })
            ->sum('amount');

        // 4. Total Gaji Karyawan Bulanan (Akumulasi Hari Masuk x Uang Harian, dibayar per bulan dari Mandiri)
        if ($this->ensureTablesExist()) {
            $payrolls = EmployeePayroll::where('outlet_id', $outletId)
                ->where('period_month', $periodMonth)
                ->with('employee')
                ->get();

            $totalEmployeePayroll = (float) $payrolls->sum('total_salary');
            $paidEmployeePayroll = (float) $payrolls->where('status', 'PAID')->sum('total_salary');
            $unpaidEmployeePayroll = (float) $payrolls->where('status', 'UNPAID')->sum('total_salary');
        } else {
            $totalEmployeePayroll = 0.0;
            $paidEmployeePayroll = 0.0;
            $unpaidEmployeePayroll = 0.0;
        }

        // 5. Nett & Split Pemilik Usaha (di Rekening Mandiri = Omset - Restock - Operasional - Gaji Karyawan)
        $totalExpense = $monthRestockExpense + $monthOperationalExpense + $totalEmployeePayroll;
        $netProfit = $monthRevenue - $totalExpense;

        $splitPengelola = round(max(0, $netProfit) * 0.5);
        $splitInvestor = round(max(0, $netProfit) * 0.5);

        return [
            'period_month' => $periodMonth,
            'period_label' => $periodDisplay->translatedFormat('F Y'),
            'days_in_month' => $periodDisplay->daysInMonth,
            'month_revenue' => $monthRevenue,
            'restock_expense' => $monthRestockExpense,
            'operational_expense' => $monthOperationalExpense,
            'employee_payroll' => $totalEmployeePayroll,
            'paid_payroll' => $paidEmployeePayroll,
            'unpaid_payroll' => $unpaidEmployeePayroll,
            'total_expense' => $totalExpense,
            'net_profit' => $netProfit,
            'split_pengelola' => $splitPengelola,
            'split_investor' => $splitInvestor,
        ];
    }

    /**
     * Catat atau ubah absensi harian karyawan, lalu sinkronkan hari masuk pada rekap gaji bulanan.
     */
    public function recordDailyAttendance(Employee $employee, string $workDate, string $status): EmployeePayroll
    {
        return DB::transaction(function () use ($employee, $workDate, $status) {
            EmployeeAttendance::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'work_date' => $workDate,
                ],
                [
                    'outlet_id' => $employee->outlet_id,
                    'status' => $status,
                ]
            );

            $dateObj = Carbon::parse($workDate);
            $periodMonth = CashflowService::resolvePeriodMonthForDate($dateObj);
            [$boundStart, $boundEnd] = CashflowService::resolvePeriodBounds($periodMonth);
            $monthStart = $boundStart->toDateString();
            $monthEnd = $boundEnd->toDateString();

            $payroll = EmployeePayroll::firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'period_month' => $periodMonth,
                ],
                [
                    'tenant_id' => $employee->tenant_id,
                    'outlet_id' => $employee->outlet_id,
                    'daily_rate' => $employee->daily_rate,
                    'days_worked' => 0,
                    'bonus' => 0,
                    'deduction' => 0,
                    'total_salary' => 0,
                    'status' => 'UNPAID',
                ]
            );

            if ($payroll->status !== 'PAID') {
                $attendances = EmployeeAttendance::where('employee_id', $employee->id)
                    ->whereBetween('work_date', [$monthStart, $monthEnd])
                    ->get();

                $daysCount = 0.0;
                foreach ($attendances as $att) {
                    if ($att->status === 'PRESENT') {
                        $daysCount += 1.0;
                    } elseif ($att->status === 'HALF_DAY') {
                        $daysCount += 0.5;
                    }
                }

                $payroll->daily_rate = $employee->daily_rate;
                $payroll->days_worked = $daysCount;
                $payroll->recalculateTotal();
                $payroll->save();
            }

            return $payroll->fresh(['employee']);
        });
    }

    /**
     * Perbarui jumlah hari masuk / bonus / potongan pada rekap gaji bulanan karyawan.
     */
    public function updatePayroll(
        EmployeePayroll $payroll,
        float $daysWorked,
        float $bonus = 0,
        float $deduction = 0,
        ?string $notes = null,
        ?float $overrideDailyRate = null
    ): EmployeePayroll {
        return DB::transaction(function () use ($payroll, $daysWorked, $bonus, $deduction, $notes, $overrideDailyRate) {
            if ($overrideDailyRate !== null) {
                $payroll->daily_rate = max(0, $overrideDailyRate);
            }

            $maxDays = Carbon::createFromFormat('Y-m', $payroll->period_month)->daysInMonth;
            $payroll->days_worked = max(0, min($maxDays, $daysWorked));
            $payroll->bonus = max(0, $bonus);
            $payroll->deduction = max(0, $deduction);
            $payroll->notes = $notes;
            $payroll->recalculateTotal();
            $payroll->save();

            return $payroll->fresh(['employee']);
        });
    }

    /**
     * Tandai gaji bulan ini SUDAH DIBAYAR dan catat mutasi kas (OUTFLOW SALARY) tanpa duplikasi.
     */
    public function markAsPaid(EmployeePayroll $payroll, ?int $userId, string $sourceAccount = 'MANDIRI'): EmployeePayroll
    {
        return DB::transaction(function () use ($payroll, $userId, $sourceAccount) {
            $payroll->loadMissing('employee');
            $payroll->recalculateTotal();

            if ($payroll->status === 'PAID') {
                return $payroll;
            }

            if ((float) $payroll->total_salary > 0 && empty($payroll->cashflow_id)) {
                $empName = $payroll->employee?->name ?? 'Karyawan';
                $daysFormatted = fmod((float) $payroll->days_worked, 1.0) == 0.0
                    ? (int) $payroll->days_worked
                    : $payroll->days_worked;

                $cashflow = Cashflow::create([
                    'tenant_id' => $payroll->tenant_id,
                    'outlet_id' => $payroll->outlet_id,
                    'user_id' => $userId,
                    'type' => 'OUTFLOW',
                    'category' => 'SALARY',
                    'amount' => $payroll->total_salary,
                    'source_account' => $sourceAccount,
                    'transaction_date' => Carbon::today()->toDateString(),
                    'reference_id' => 'PAYROLL-' . $payroll->id,
                    'description' => "Gaji Bulanan {$empName} ({$payroll->period_month}): {$daysFormatted} hari x Rp " . number_format($payroll->daily_rate, 0, ',', '.'),
                    'is_h_minus_one_deduction' => false,
                ]);

                $payroll->cashflow_id = $cashflow->id;
            }

            $payroll->status = 'PAID';
            $payroll->paid_at = now();
            $payroll->save();

            return $payroll->fresh(['employee']);
        });
    }
}

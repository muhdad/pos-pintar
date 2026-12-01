<?php

namespace App\Http\Controllers\Backoffice;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeePayroll;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Services\Export\ExcelExportService;
use App\Services\Hr\PayrollService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function __construct(
        protected PayrollService $payrollService
    ) {}

    /**
     * Index Karyawan, Absensi Harian, & Rekap Gaji Bulanan (Uang Harian x Hari Masuk).
     */
    public function index(Request $request): View
    {
        $tenant = $request->user()?->tenant ?? Tenant::first();
        $outlet = $tenant?->outlets()->first() ?? Outlet::first();

        $periodMonth = $request->input('month', Carbon::now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', (string) $periodMonth)) {
            $periodMonth = Carbon::now()->format('Y-m');
        }

        $attendanceDate = $request->input('attendance_date', Carbon::today()->toDateString());

        $financialSummary = $this->payrollService->getMonthlyFinancialSummary(
            $tenant->id,
            $outlet->id,
            $periodMonth
        );

        $employees = Employee::where('outlet_id', $outlet->id)
            ->orderBy('is_active', 'desc')
            ->orderBy('name', 'asc')
            ->get();

        $payrolls = EmployeePayroll::where('outlet_id', $outlet->id)
            ->where('period_month', $periodMonth)
            ->with('employee')
            ->get()
            ->sortBy(fn ($p) => $p->employee?->name ?? '')
            ->values();

        $todayAttendances = EmployeeAttendance::where('outlet_id', $outlet->id)
            ->whereDate('work_date', $attendanceDate)
            ->get()
            ->keyBy('employee_id');

        return view('backoffice.employees.index', compact(
            'tenant',
            'outlet',
            'periodMonth',
            'attendanceDate',
            'financialSummary',
            'employees',
            'payrolls',
            'todayAttendances'
        ));
    }

    /**
     * Tambah Karyawan Baru dengan Upah Harian.
     */
    public function store(Request $request): RedirectResponse
    {
        $tenant = $request->user()?->tenant ?? Tenant::first();
        $outlet = $tenant?->outlets()->first() ?? Outlet::first();

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'position' => 'required|string|max:100',
            'phone' => 'nullable|string|max:30',
            'daily_rate' => 'required|numeric|min:0',
            'is_active' => 'nullable',
        ]);

        $employee = Employee::create([
            'tenant_id' => $tenant->id,
            'outlet_id' => $outlet->id,
            'name' => $validated['name'],
            'position' => $validated['position'],
            'phone' => $validated['phone'] ?? null,
            'daily_rate' => $validated['daily_rate'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        $periodMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $this->payrollService->ensureMonthlyPayrolls($tenant->id, $outlet->id, $periodMonth);

        return redirect()->route('backoffice.employees.index', ['month' => $periodMonth])
            ->with('status', "Karyawan '{$employee->name}' (Rp " . number_format($employee->daily_rate, 0, ',', '.') . "/hari) berhasil ditambahkan!");
    }

    /**
     * Perbarui Data Karyawan & Sinkronkan Uang Harian pada Payroll Bulan Berjalan yang Belum Dibayar.
     */
    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'position' => 'required|string|max:100',
            'phone' => 'nullable|string|max:30',
            'daily_rate' => 'required|numeric|min:0',
            'is_active' => 'nullable',
        ]);

        $employee->update([
            'name' => $validated['name'],
            'position' => $validated['position'],
            'phone' => $validated['phone'] ?? null,
            'daily_rate' => $validated['daily_rate'],
            'is_active' => $request->boolean('is_active'),
        ]);

        // Sinkronkan uang harian pada payroll bulan yang masih UNPAID
        $periodMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $payroll = EmployeePayroll::where('employee_id', $employee->id)
            ->where('period_month', $periodMonth)
            ->where('status', 'UNPAID')
            ->first();

        if ($payroll) {
            $payroll->daily_rate = $employee->daily_rate;
            $payroll->recalculateTotal();
            $payroll->save();
        }

        return redirect()->route('backoffice.employees.index', ['month' => $periodMonth])
            ->with('status', "Data karyawan '{$employee->name}' berhasil diperbarui!");
    }

    /**
     * Hapus Data Karyawan beserta riwayat absensi & payroll terkait.
     */
    public function destroy(Request $request, Employee $employee): RedirectResponse
    {
        $name = $employee->name;

        DB::transaction(function () use ($employee) {
            $employee->attendances()->delete();
            $employee->payrolls()->delete();
            $employee->delete();
        });

        return redirect()->route('backoffice.employees.index', ['month' => $request->input('month', Carbon::now()->format('Y-m'))])
            ->with('status', "Data karyawan '{$name}' berhasil dihapus.");
    }

    /**
     * Catat Absensi Harian Karyawan (Hadir / Setengah Hari / Tidak Masuk).
     */
    public function markAttendance(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'work_date' => 'required|date',
            'status' => 'required|string|in:PRESENT,HALF_DAY,ABSENT',
        ]);

        $payroll = $this->payrollService->recordDailyAttendance(
            $employee,
            $validated['work_date'],
            $validated['status']
        );

        $statusLabel = match ($validated['status']) {
            'PRESENT' => 'Hadir Penuh',
            'HALF_DAY' => 'Setengah Hari',
            default => 'Tidak Masuk',
        };

        return redirect()->route('backoffice.employees.index', [
            'month' => $payroll->period_month,
            'attendance_date' => $validated['work_date'],
        ])->with('status', "Absensi {$employee->name} (" . Carbon::parse($validated['work_date'])->format('d/m/Y') . "): {$statusLabel}. Total masuk: {$payroll->days_worked} hari.");
    }

    /**
     * Update Manual Hari Masuk / Bonus / Potongan pada Payroll Bulanan.
     */
    public function updatePayroll(Request $request, EmployeePayroll $payroll): RedirectResponse
    {
        if ($payroll->status === 'PAID') {
            return back()->with('error', 'Gaji bulan ini sudah berstatus LUNAS dibayarkan sehingga tidak dapat diubah.');
        }

        $validated = $request->validate([
            'days_worked' => 'required|numeric|min:0|max:31',
            'bonus' => 'nullable|numeric|min:0',
            'deduction' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $updated = $this->payrollService->updatePayroll(
            $payroll,
            (float) $validated['days_worked'],
            (float) ($validated['bonus'] ?? 0),
            (float) ($validated['deduction'] ?? 0),
            $validated['notes'] ?? null
        );

        return redirect()->route('backoffice.employees.index', ['month' => $payroll->period_month])
            ->with('status', "Rekap gaji {$updated->employee?->name} diperbarui ({$updated->days_worked} hari = Rp " . number_format($updated->total_salary, 0, ',', '.') . ").");
    }

    /**
     * Quick Action: Isi Full Sebulan (Jumlah Hari Kalender Penuh x Uang Harian).
     */
    public function setFullMonth(EmployeePayroll $payroll): RedirectResponse
    {
        if ($payroll->status === 'PAID') {
            return back()->with('error', 'Gaji bulan ini sudah dibayarkan.');
        }

        $daysInMonth = Carbon::createFromFormat('Y-m', $payroll->period_month)->daysInMonth;
        $updated = $this->payrollService->updatePayroll(
            $payroll,
            $daysInMonth,
            (float) $payroll->bonus,
            (float) $payroll->deduction,
            $payroll->notes
        );

        return redirect()->route('backoffice.employees.index', ['month' => $payroll->period_month])
            ->with('status', "{$updated->employee?->name} di-set masuk FULL {$daysInMonth} hari = Rp " . number_format($updated->total_salary, 0, ',', '.') . "!");
    }

    /**
     * Bayarkan Gaji Bulanan & Catat Otomatis ke Arus Kas (SALARY).
     */
    public function payPayroll(Request $request, EmployeePayroll $payroll): RedirectResponse
    {
        $validated = $request->validate([
            'source_account' => 'nullable|string|in:MANDIRI,BCA,CASH_DRAWER,BANK_ACCOUNT,PETTY_CASH',
        ]);

        $paid = $this->payrollService->markAsPaid(
            $payroll,
            $request->user()?->id,
            $validated['source_account'] ?? 'MANDIRI'
        );

        return redirect()->route('backoffice.employees.index', ['month' => $payroll->period_month])
            ->with('status', "Gaji {$paid->employee?->name} sebesar Rp " . number_format($paid->total_salary, 0, ',', '.') . " ditandai SUDAH DIBAYAR & dicatat ke Arus Kas.");
    }

    /**
     * Export Laporan Gaji Karyawan & Split Pemilik Usaha ke Excel (.xls).
     */
    public function exportExcel(Request $request, ExcelExportService $excelService): StreamedResponse
    {
        $tenant = $request->user()?->tenant ?? Tenant::first();
        $outlet = $tenant?->outlets()->first() ?? Outlet::first();
        $periodMonth = $request->input('month', Carbon::now()->format('Y-m'));

        $financialSummary = $this->payrollService->getMonthlyFinancialSummary(
            $tenant->id,
            $outlet->id,
            $periodMonth
        );

        $payrolls = EmployeePayroll::where('outlet_id', $outlet->id)
            ->where('period_month', $periodMonth)
            ->with('employee')
            ->get()
            ->sortBy(fn ($p) => $p->employee?->name ?? '')
            ->values();

        $summary = [
            'Outlet / Cabang' => $outlet->name ?? 'Cabang Utama',
            'Periode Bulan' => $financialSummary['period_label'],
            'Omset Kotor Bulan Ini' => 'Rp ' . number_format($financialSummary['month_revenue'], 0, ',', '.'),
            'Total Pengeluaran Restock' => '-Rp ' . number_format($financialSummary['restock_expense'], 0, ',', '.'),
            'Biaya Operasional Lain' => '-Rp ' . number_format($financialSummary['operational_expense'], 0, ',', '.'),
            'Total Gaji Karyawan' => '-Rp ' . number_format($financialSummary['employee_payroll'], 0, ',', '.'),
            'Pendapatan Bersih Siap Split' => 'Rp ' . number_format($financialSummary['net_profit'], 0, ',', '.'),
            'Split Pemilik (50% Pengelola)' => 'Rp ' . number_format($financialSummary['split_pengelola'], 0, ',', '.'),
            'Split Pemilik (50% Pemodal / Owner)' => 'Rp ' . number_format($financialSummary['split_investor'], 0, ',', '.'),
        ];

        $headers = [
            'No',
            'Nama Karyawan',
            'Jabatan',
            'Uang Harian (Rp)',
            'Hari Masuk',
            'Bonus (Rp)',
            'Potongan (Rp)',
            'Total Gaji (Rp)',
            'Status Pembayaran',
        ];

        $rows = [];
        foreach ($payrolls as $i => $p) {
            $rows[] = [
                ['value' => $i + 1, 'type' => 'center'],
                ['value' => $p->employee?->name ?? '-', 'type' => 'text'],
                ['value' => $p->employee?->position ?? '-', 'type' => 'text'],
                ['value' => (float) $p->daily_rate, 'type' => 'currency'],
                ['value' => (float) $p->days_worked, 'type' => 'num'],
                ['value' => (float) $p->bonus, 'type' => 'currency'],
                ['value' => (float) $p->deduction, 'type' => 'currency'],
                ['value' => (float) $p->total_salary, 'type' => 'currency'],
                ['value' => $p->status === 'PAID' ? 'SUDAH DIBAYAR' : 'BELUM DIBAYAR', 'type' => $p->status === 'PAID' ? 'badge-in' : 'badge-warn'],
            ];
        }

        $totals = [
            'TOTAL GAJI KARYAWAN',
            '',
            '',
            '',
            ['value' => (float) $payrolls->sum('days_worked'), 'type' => 'num'],
            ['value' => (float) $payrolls->sum('bonus'), 'type' => 'currency'],
            ['value' => (float) $payrolls->sum('deduction'), 'type' => 'currency'],
            ['value' => (float) $payrolls->sum('total_salary'), 'type' => 'currency'],
            '',
        ];

        return $excelService->download(
            filename: "Rekap_Gaji_Split_{$periodMonth}_" . Carbon::now()->format('Ymd_His') . '.xls',
            title: 'REKAP GAJI KARYAWAN HARIAN & SPLIT PEMILIK USAHA — SOTO LAMONGAN LESTARI',
            subtitle: "Periode: {$financialSummary['period_label']} | Dicetak: " . Carbon::now()->format('d/m/Y H:i'),
            summary: $summary,
            headers: $headers,
            rows: $rows,
            totals: $totals
        );
    }
}

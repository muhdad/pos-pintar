<?php

namespace Tests\Feature;

use App\Models\Cashflow;
use App\Models\Employee;
use App\Models\EmployeePayroll;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Hr\PayrollService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevisionFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Outlet $outlet;
    protected User $owner;
    protected User $finance;
    protected User $manager;
    protected User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Soto Lamongan Lestari',
            'slug' => 'sll-test',
            'owner_phone' => '085213254219',
            'is_active' => true,
        ]);

        $this->outlet = Outlet::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Cabang Utama',
            'type' => 'RESTO',
        ]);

        $this->owner = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => 'OWNER',
        ]);
        $this->finance = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => 'FINANCE',
        ]);
        $this->manager = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => 'MANAGER',
        ]);
        $this->cashier = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => 'CASHIER',
        ]);
    }

    public function test_employee_daily_payroll_full_month_and_owner_split_calculation(): void
    {
        $periodMonth = Carbon::now()->format('Y-m');
        $daysInMonth = Carbon::now()->daysInMonth;

        // 1. Tambah Karyawan dengan uang harian Rp 100.000
        $res = $this->actingAs($this->owner)->post(route('backoffice.employees.store'), [
            'name' => 'Budi Koki',
            'position' => 'Koki',
            'daily_rate' => 100000,
            'is_active' => 1,
            'month' => $periodMonth,
        ]);
        $res->assertRedirect();

        $employee = Employee::where('name', 'Budi Koki')->firstOrFail();
        $payroll = EmployeePayroll::where('employee_id', $employee->id)
            ->where('period_month', $periodMonth)
            ->firstOrFail();

        // 2. Simulasi Omset Bulan Ini Rp 10.000.000 & Restock Rp 2.000.000
        Order::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->cashier->id,
            'order_number' => 'POS-TEST-001',
            'status' => 'PAID',
            'total_amount' => 10000000,
            'final_amount' => 10000000,
        ]);

        Cashflow::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->owner->id,
            'type' => 'OUTFLOW',
            'category' => 'RESTOCK_PURCHASE',
            'amount' => 2000000,
            'source_account' => 'CASH_DRAWER',
            'transaction_date' => Carbon::today()->toDateString(),
            'description' => 'Restock Daging',
        ]);

        // 3. Klik Full Bulan untuk Budi -> daysInMonth * 100.000
        $this->actingAs($this->owner)
            ->post(route('backoffice.employees.payrolls.full-month', $payroll->id))
            ->assertRedirect();

        $payroll->refresh();
        $expectedSalary = $daysInMonth * 100000;
        $this->assertEquals($daysInMonth, (float) $payroll->days_worked);
        $this->assertEquals($expectedSalary, (float) $payroll->total_salary);

        // 4. Bayar gaji dan pastikan tidak double-count pada perhitungan net profit & split
        $this->actingAs($this->owner)
            ->post(route('backoffice.employees.payrolls.pay', $payroll->id), [
                'source_account' => 'CASH_DRAWER',
            ])
            ->assertRedirect();

        $payroll->refresh();
        $this->assertEquals('PAID', $payroll->status);
        $this->assertNotNull($payroll->cashflow_id);

        $summary = app(PayrollService::class)->getMonthlyFinancialSummary(
            $this->tenant->id,
            $this->outlet->id,
            $periodMonth
        );

        $expectedNet = 10000000 - 2000000 - $expectedSalary;
        $this->assertEquals($expectedSalary, $summary['employee_payroll']);
        $this->assertEquals(0.0, $summary['operational_expense']);
        $this->assertEquals($expectedNet, $summary['net_profit']);
        $this->assertEquals(round(max(0, $expectedNet) * 0.5), $summary['split_investor']);
    }

    public function test_payroll_service_auto_migrates_missing_tables_without_crashing(): void
    {
        \Illuminate\Support\Facades\Schema::dropIfExists('employee_attendances');
        \Illuminate\Support\Facades\Schema::dropIfExists('employee_payrolls');
        \Illuminate\Support\Facades\Schema::dropIfExists('employees');
        \Illuminate\Support\Facades\DB::table('migrations')
            ->where('migration', '2026_11_29_000001_create_employees_and_payrolls_tables')
            ->delete();

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertStatus(200);

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('employees'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('employee_payrolls'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('employee_attendances'));
    }

    public function test_role_scoping_and_cashier_logout_ui(): void
    {
        // 1. CASHIER: di /pos tidak ada tombol Backoffice, harus ada tombol Logout
        $posResponse = $this->actingAs($this->cashier)->get(route('pos.index'));
        $posResponse->assertStatus(200);
        $posResponse->assertDontSee('>Backoffice<', false);
        $posResponse->assertSee('Logout');
        $posResponse->assertSee(route('logout'));

        // CASHIER dilarang akses Backoffice
        $this->actingAs($this->cashier)
            ->get(route('dashboard'))
            ->assertRedirect(route('pos.index'));

        // 2. OWNER: di /pos masih bisa lihat tombol Backoffice + Logout
        $ownerPos = $this->actingAs($this->owner)->get(route('pos.index'));
        $ownerPos->assertStatus(200);
        $ownerPos->assertSee('Backoffice');
        $ownerPos->assertSee('Logout');

        // 3. FINANCE: tidak melihat tombol/link Kasir POS di dashboard & diblokir dari /pos serta /backoffice/users
        $financeDash = $this->actingAs($this->finance)->get(route('dashboard'));
        $financeDash->assertStatus(200);
        $financeDash->assertDontSee(route('pos.index'));
        $financeDash->assertDontSee('>Buka Layar Kasir<', false);
        $financeDash->assertDontSee('Kelola Staf & Akun', false);
        $financeDash->assertSee('Arus Kas & Buku Kas', false);
        $financeDash->assertSee('Perhitungan Bagi Hasil', false);

        $this->actingAs($this->finance)
            ->get(route('pos.index'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($this->finance)
            ->get(route('backoffice.users.index'))
            ->assertStatus(403);

        // 4. MANAGER: tidak melihat Arus Kas, Kelola Staf, Settings, ataupun Split Bill Pemilik
        $managerDash = $this->actingAs($this->manager)->get(route('dashboard'));
        $managerDash->assertStatus(200);
        $managerDash->assertSee('Buka Layar Kasir', false);
        $managerDash->assertSee('Absensi Karyawan', false);
        $managerDash->assertDontSee('Arus Kas & Buku Kas', false);
        $managerDash->assertDontSee('Kelola Staf & Akun', false);
        $managerDash->assertDontSee('Outlet & QRIS Toko', false);
        $managerDash->assertDontSee('Perhitungan Bagi Hasil', false);

        $this->actingAs($this->manager)
            ->get(route('backoffice.cashflow.index'))
            ->assertStatus(403);

        $this->actingAs($this->manager)
            ->post(route('backoffice.employees.store'), [
                'name' => 'Unauthorized',
                'position' => 'Staf',
                'daily_rate' => 50000,
            ])
            ->assertStatus(403);
    }
}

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

        // 4. Bayar gaji dari Mandiri dan pastikan tidak double-count & Restock di BCA tidak memotong Nett Mandiri
        $this->actingAs($this->owner)
            ->post(route('backoffice.employees.payrolls.pay', $payroll->id), [
                'source_account' => 'MANDIRI',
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

        // Nett Mandiri = Omset (10jt) - Gaji Bulanan (tanpa dipotong restock BCA 2jt)
        $expectedNet = 10000000 - $expectedSalary;
        $this->assertEquals(2000000.0, $summary['restock_expense']);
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

    public function test_simple_menu_management_and_monthly_rollover_on_the_first(): void
    {
        // 1. Kelola Menu Kasir (simpel tanpa detail BOM/Resep) bisa diakses Owner & Manager, disembunyikan dari Finance
        $cat = \App\Models\Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Soto Spesial',
        ]);

        $this->actingAs($this->owner)
            ->get(route('backoffice.products'))
            ->assertStatus(200)
            ->assertSee('Manajemen Menu Kasir')
            ->assertDontSee('Komposisi Resep (BOM)');

        $this->actingAs($this->owner)
            ->post(route('backoffice.products.store'), [
                'name' => 'Soto Ayam Kampung',
                'category_id' => $cat->id,
                'selling_price' => 18000,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Soto Ayam Kampung',
            'selling_price' => 18000,
        ]);

        // 2. Isolasi periode per tanggal 1: transaksi bulan lalu tidak masuk hitungan bulan berjalan
        $lastMonth = Carbon::now()->subMonthNoOverflow();
        $oldOrder = Order::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->cashier->id,
            'order_number' => 'POS-OLD-MONTH',
            'status' => 'PAID',
            'total_amount' => 500000,
            'final_amount' => 500000,
        ]);
        $oldOrder->created_at = $lastMonth->copy()->startOfMonth()->addDays(2);
        $oldOrder->save();

        Order::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->cashier->id,
            'order_number' => 'POS-NEW-MONTH',
            'status' => 'PAID',
            'total_amount' => 25000,
            'final_amount' => 25000,
        ]);

        $ordersPage = $this->actingAs($this->owner)->get(route('backoffice.orders'));
        $ordersPage->assertStatus(200);
        $ordersPage->assertSee('POS-NEW-MONTH');
        $ordersPage->assertDontSee('POS-OLD-MONTH');

        // 3. Command app:monthly-rollover & tombol Reset Database Transaksi Baru (Menu & Karyawan tetap utuh)
        Employee::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'name' => 'Siti Kasir',
            'position' => 'Kasir',
            'daily_rate' => 75000,
            'is_active' => true,
        ]);

        $this->artisan('app:monthly-rollover')->assertExitCode(0);

        $this->actingAs($this->owner)
            ->post(route('backoffice.settings.reset-transactions'))
            ->assertRedirect(route('dashboard'));

        $this->assertEquals(0, Order::where('tenant_id', $this->tenant->id)->count());
        $this->assertDatabaseHas('products', ['name' => 'Soto Ayam Kampung']);
        $this->assertDatabaseHas('employees', ['name' => 'Siti Kasir']);
    }

    public function test_can_edit_deactivate_and_delete_employee(): void
    {
        $emp = Employee::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'name' => 'Karyawan Edit',
            'position' => 'Pelayan',
            'daily_rate' => 60000,
            'is_active' => true,
        ]);

        // Edit nama, upah harian, dan nonaktifkan (unchecked checkbox)
        $this->actingAs($this->owner)
            ->put(route('backoffice.employees.update', $emp->id), [
                'name' => 'Karyawan Edited',
                'position' => 'Koki',
                'phone' => '08123456789',
                'daily_rate' => 95000,
            ])
            ->assertRedirect();

        $emp->refresh();
        $this->assertEquals('Karyawan Edited', $emp->name);
        $this->assertEquals('Koki', $emp->position);
        $this->assertEquals(95000, (float) $emp->daily_rate);
        $this->assertFalse($emp->is_active);

        // Hapus karyawan
        $this->actingAs($this->owner)
            ->delete(route('backoffice.employees.destroy', $emp->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('employees', ['id' => $emp->id]);
    }

    public function test_pos_discount_rupiah_and_percentage_sync_and_receipt_render(): void
    {
        $cat = \App\Models\Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Soto',
        ]);
        $product = \App\Models\Product::create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $cat->id,
            'name' => 'Soto Ayam Spesial',
            'selling_price' => 20000,
            'cogs' => 0,
            'is_active' => true,
        ]);

        // 1. Cek UI kasir punya pemilih diskon Rp dan % serta baris Diskon di struk
        $posPage = $this->actingAs($this->cashier)->get(route('pos.index'));
        $posPage->assertStatus(200);
        $posPage->assertSee("setDiscountType('NOMINAL')", false);
        $posPage->assertSee("setDiscountType('PERCENT')", false);
        $posPage->assertSee('completedOrder?.discount_amount', false);

        // 2. Sync transaksi dengan diskon (misal 10% dari Rp 40.000 = Rp 4.000 -> total Rp 36.000)
        $orderId = (string) \Illuminate\Support\Str::uuid();
        $this->actingAs($this->cashier)
            ->postJson('/api/pos/sync', [
                'orders' => [[
                    'id' => $orderId,
                    'tenant_id' => $this->tenant->id,
                    'outlet_id' => $this->outlet->id,
                    'order_number' => 'POS-DISC-001',
                    'discount_amount' => 4000,
                    'tax_amount' => 0,
                    'items' => [[
                        'product_id' => $product->id,
                        'quantity' => 2,
                        'unit_price' => 20000,
                    ]],
                    'payment' => [
                        'method' => 'CASH',
                        'amount' => 36000,
                    ],
                ]],
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'synced_count' => 1]);

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'total_amount' => 40000,
            'discount_amount' => 4000,
            'final_amount' => 36000,
        ]);

        // 3. Hold & Settle Open Bill dengan pembaruan diskon Rp 5.000
        $holdId = (string) \Illuminate\Support\Str::uuid();
        $this->actingAs($this->cashier)
            ->postJson('/api/pos/hold-order', [
                'id' => $holdId,
                'tenant_id' => $this->tenant->id,
                'outlet_id' => $this->outlet->id,
                'discount_amount' => 0,
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'unit_price' => 20000,
                ]],
            ])
            ->assertOk();

        $this->actingAs($this->cashier)
            ->postJson("/api/pos/open-bills/{$holdId}/settle", [
                'discount_amount' => 5000,
                'payment' => [
                    'method' => 'CASH',
                    'amount' => 15000,
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $holdId,
            'status' => 'PAID',
            'total_amount' => 20000,
            'discount_amount' => 5000,
            'final_amount' => 15000,
        ]);
    }

    public function test_dashboard_and_cashflow_use_modal_awal_and_nett_gross_without_h1_deduction(): void
    {
        // -1. Data sebelum 1 Des 2026 (misal 30 Nov) TIDAK boleh ikut tertarik ke saldo rekening Desember
        $oldTestOrder = \App\Models\Order::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->cashier->id,
            'order_number' => 'ORD-TEST-NOV30',
            'status' => 'PAID',
            'total_amount' => 436000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'final_amount' => 436000,
        ]);
        $oldTestOrder->created_at = \Carbon\Carbon::parse('2026-11-30 19:00:00');
        $oldTestOrder->save();

        \App\Models\Cashflow::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->owner->id,
            'type' => 'OUTFLOW',
            'category' => 'RESTOCK_PURCHASE',
            'amount' => 223000,
            'source_account' => 'BCA',
            'transaction_date' => '2026-11-30',
            'description' => 'Data tes lama Nov 30',
            'is_h_minus_one_deduction' => false,
        ]);

        // 0. Modal awal per tanggal 1 Desember 2026 masuk ke Rekening BCA
        \App\Models\Cashflow::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->owner->id,
            'type' => 'INFLOW',
            'category' => 'CAPITAL_IN',
            'amount' => 1000000,
            'source_account' => 'BCA',
            'transaction_date' => '2026-12-01',
            'description' => 'Suntik modal belanja untuk tgl 1',
            'is_h_minus_one_deduction' => false,
        ]);

        // 1. Owner mencatat Modal Awal hari ini ke Rekening BCA langsung dari modal Dashboard
        $this->actingAs($this->owner)
            ->post('/backoffice/cashflow/income', [
                'category' => 'CAPITAL_IN',
                'amount' => 500000,
                'description' => 'Modal awal harian toko',
                'source_account' => 'BCA',
                'transaction_date' => now()->toDateString(),
                'redirect_to' => 'dashboard',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('cashflows', [
            'outlet_id' => $this->outlet->id,
            'type' => 'INFLOW',
            'category' => 'CAPITAL_IN',
            'source_account' => 'BCA',
            'amount' => 500000,
        ]);

        // 2. Buat Order hari ini (Gross Rp 300.000 -> Mandiri), Restock hari ini (Rp 120.000 -> BCA),
        //    Bayar Gaji hari ini (Rp 80.000 -> Mandiri), dan Topup BCA dari Mandiri (Rp 50.000)
        \App\Models\Order::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->cashier->id,
            'order_number' => 'ORD-NETT-001',
            'status' => 'PAID',
            'total_amount' => 300000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'final_amount' => 300000,
        ]);

        \App\Models\Cashflow::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->owner->id,
            'type' => 'OUTFLOW',
            'category' => 'RESTOCK_PURCHASE',
            'amount' => 120000,
            'source_account' => 'BCA',
            'transaction_date' => now()->toDateString(),
            'description' => 'Belanja daging & sayur hari ini',
            'is_h_minus_one_deduction' => false,
        ]);

        \App\Models\Cashflow::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->owner->id,
            'type' => 'OUTFLOW',
            'category' => 'SALARY',
            'amount' => 80000,
            'source_account' => 'MANDIRI',
            'transaction_date' => now()->toDateString(),
            'description' => 'Bayar gaji harian kasir',
            'is_h_minus_one_deduction' => false,
        ]);

        $this->actingAs($this->owner)
            ->post('/backoffice/cashflow/topup-bca', [
                'amount' => 50000,
                'transaction_date' => now()->toDateString(),
                'description' => 'Topup kas modal BCA',
                'redirect_to' => 'dashboard',
            ])
            ->assertRedirect(route('dashboard'));

        // 3. Verifikasi Dashboard menampilkan Saldo BCA & Mandiri, Modal BCA, 5 pilar & tanpa tanda minus
        $dashboardRes = $this->actingAs($this->owner)->get('/dashboard');
        $dashboardRes->assertOk();
        $dashboardRes->assertSee('Saldo Rekening BCA');
        $dashboardRes->assertSee('Saldo Rekening Mandiri');
        $dashboardRes->assertSee('Total Saldo (BCA + Mandiri)');
        $dashboardRes->assertSee('Suntik modal belanja untuk tgl 1');
        $dashboardRes->assertSee('1.500.000'); // Modal Awal BCA (1jt tgl 30 Nov + 500rb hari ini)
        $dashboardRes->assertSee('1.430.000'); // Saldo BCA (1.500.000 + 50.000 topup - 120.000 restock)
        $dashboardRes->assertSee('170.000'); // Saldo Mandiri & Nett Mandiri (300rb - 80rb gaji - 50rb topup BCA)
        $dashboardRes->assertSee('1.600.000'); // Total Saldo (BCA 1.430.000 + Mandiri 170.000)
        $dashboardRes->assertSee('Omset Hari Ini');
        $dashboardRes->assertSee('Restock Hari Ini');
        $dashboardRes->assertSee('Bayar Gaji');
        $dashboardRes->assertSee('Nett &amp; Gross', false);
        $dashboardRes->assertSee('300.000');
        $dashboardRes->assertSee('1 transaksi');
        $dashboardRes->assertSee('Tunai Rp300.000');
        $dashboardRes->assertSee('120.000');
        $dashboardRes->assertSee('80.000');
        $dashboardRes->assertDontSee('Data tes lama Nov 30');
        $dashboardRes->assertDontSee('436.000');
        $dashboardRes->assertDontSee('223.000');
        $dashboardRes->assertDontSee('-Rp120.000');
        $dashboardRes->assertDontSee('-Rp80.000');
        $dashboardRes->assertDontSee('Bagi Hasil Kemarin (H-1)');
        $dashboardRes->assertDontSee('Omset Kemarin (H-1)');

        // 4. Verifikasi Arus Kas (Cashflow) memakai Saldo BCA & Mandiri + Nett/Gross Mandiri tanpa H-1
        $cashflowRes = $this->actingAs($this->owner)->get('/backoffice/cashflow');
        $cashflowRes->assertOk();
        $cashflowRes->assertSee('Saldo Rekening BCA');
        $cashflowRes->assertSee('Saldo Rekening Mandiri');
        $cashflowRes->assertSee('1.430.000');
        $cashflowRes->assertSee('170.000');
        $cashflowRes->assertSee('1.600.000');
        $cashflowRes->assertSee('Omset Hari Ini');
        $cashflowRes->assertSeeInOrder(['Restock Hari Ini', 'Rp 120.000', 'Bayar Gaji', 'Rp 80.000']);
        $cashflowRes->assertSee('Nett &amp; Gross', false);
        $cashflowRes->assertDontSee('Potong H-1?');
        $cashflowRes->assertDontSee('Sisa Kas Omzet H-1');
    }

    public function test_open_bill_hold_and_settle_persists_newly_added_items_and_total(): void
    {
        $cat = \App\Models\Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Menu Utama',
        ]);
        $soto = \App\Models\Product::create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $cat->id,
            'name' => 'Soto Ayam',
            'selling_price' => 20000,
            'cogs' => 10000,
            'is_active' => true,
        ]);
        $leMineral = \App\Models\Product::create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $cat->id,
            'name' => 'Le Mineral Dingin',
            'selling_price' => 5000,
            'cogs' => 2500,
            'is_active' => true,
        ]);

        // 1. Skenario Online Settle: Hold Rp 20.000 -> tambah Le Mineral Rp 5.000 saat bayar -> harus tersimpan Rp 25.000
        $holdOnlineId = (string) \Illuminate\Support\Str::uuid();
        $this->actingAs($this->cashier)
            ->postJson('/api/pos/hold-order', [
                'id' => $holdOnlineId,
                'tenant_id' => $this->tenant->id,
                'outlet_id' => $this->outlet->id,
                'customer_name' => 'Meja 1',
                'discount_amount' => 0,
                'tax_amount' => 0,
                'items' => [[
                    'product_id' => $soto->id,
                    'quantity' => 1,
                    'unit_price' => 20000,
                ]],
            ])
            ->assertOk();

        $this->actingAs($this->cashier)
            ->postJson("/api/pos/open-bills/{$holdOnlineId}/settle", [
                'customer_name' => 'Meja 1 [DINE_IN]',
                'discount_amount' => 0,
                'tax_amount' => 0,
                'items' => [
                    [
                        'product_id' => $soto->id,
                        'quantity' => 1,
                        'unit_price' => 20000,
                    ],
                    [
                        'product_id' => $leMineral->id,
                        'quantity' => 1,
                        'unit_price' => 5000,
                    ],
                ],
                'payment' => [
                    'method' => 'CASH',
                    'amount' => 25000,
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $holdOnlineId,
            'status' => 'PAID',
            'total_amount' => 25000,
            'final_amount' => 25000,
        ]);
        $this->assertEquals(2, \App\Models\OrderItem::where('order_id', $holdOnlineId)->count());
        $this->assertDatabaseHas('order_items', [
            'order_id' => $holdOnlineId,
            'product_id' => $leMineral->id,
            'quantity' => 1,
            'unit_price' => 5000,
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $holdOnlineId,
            'amount' => 25000,
            'status' => 'SETTLED',
        ]);

        // 2. Skenario Re-Hold: Hold Rp 20.000 -> hold ulang setelah tambah Le Mineral Rp 5.000 -> PENDING ter-update Rp 25.000
        $reholdId = (string) \Illuminate\Support\Str::uuid();
        $this->actingAs($this->cashier)
            ->postJson('/api/pos/hold-order', [
                'id' => $reholdId,
                'tenant_id' => $this->tenant->id,
                'outlet_id' => $this->outlet->id,
                'items' => [[
                    'product_id' => $soto->id,
                    'quantity' => 1,
                    'unit_price' => 20000,
                ]],
            ])
            ->assertOk();

        $this->actingAs($this->cashier)
            ->postJson('/api/pos/hold-order', [
                'id' => $reholdId,
                'tenant_id' => $this->tenant->id,
                'outlet_id' => $this->outlet->id,
                'items' => [
                    [
                        'product_id' => $soto->id,
                        'quantity' => 1,
                        'unit_price' => 20000,
                    ],
                    [
                        'product_id' => $leMineral->id,
                        'quantity' => 1,
                        'unit_price' => 5000,
                    ],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $reholdId,
            'status' => 'PENDING',
            'total_amount' => 25000,
            'final_amount' => 25000,
        ]);
        $this->assertEquals(2, \App\Models\OrderItem::where('order_id', $reholdId)->count());

        // 3. Skenario Offline Sync Settle: Hold Rp 20.000 -> checkout offline lalu sync via /api/pos/sync dengan tambahan Rp 5.000
        $offlineHoldId = (string) \Illuminate\Support\Str::uuid();
        $this->actingAs($this->cashier)
            ->postJson('/api/pos/hold-order', [
                'id' => $offlineHoldId,
                'tenant_id' => $this->tenant->id,
                'outlet_id' => $this->outlet->id,
                'items' => [[
                    'product_id' => $soto->id,
                    'quantity' => 1,
                    'unit_price' => 20000,
                ]],
            ])
            ->assertOk();

        $this->actingAs($this->cashier)
            ->postJson('/api/pos/sync', [
                'orders' => [[
                    'id' => $offlineHoldId,
                    'tenant_id' => $this->tenant->id,
                    'outlet_id' => $this->outlet->id,
                    'status' => 'PAID',
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                    'items' => [
                        [
                            'product_id' => $soto->id,
                            'quantity' => 1,
                            'unit_price' => 20000,
                        ],
                        [
                            'product_id' => $leMineral->id,
                            'quantity' => 1,
                            'unit_price' => 5000,
                        ],
                    ],
                    'payment' => [
                        'method' => 'CASH',
                        'amount' => 25000,
                    ],
                ]],
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'synced_count' => 1]);

        $this->assertDatabaseHas('orders', [
            'id' => $offlineHoldId,
            'status' => 'PAID',
            'total_amount' => 25000,
            'final_amount' => 25000,
        ]);
        $this->assertEquals(2, \App\Models\OrderItem::where('order_id', $offlineHoldId)->count());
        $this->assertDatabaseHas('payments', [
            'order_id' => $offlineHoldId,
            'amount' => 25000,
            'status' => 'SETTLED',
        ]);
    }

    public function test_monthly_revenue_chart_and_percentage_breakdown_on_dashboard_and_cashflow(): void
    {
        // Bulan berjalan (Des 2026): 1 transaksi CASH (Rp 300.000) & 1 transaksi QRIS (Rp 300.000) = Total Rp 600.000
        $cashOrder = \App\Models\Order::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->cashier->id,
            'order_number' => 'ORD-CUR-CASH',
            'status' => 'PAID',
            'total_amount' => 300000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'final_amount' => 300000,
        ]);
        \App\Models\Payment::create([
            'order_id' => $cashOrder->id,
            'method' => 'CASH',
            'amount' => 300000,
            'status' => 'SETTLED',
        ]);

        $qrisOrder = \App\Models\Order::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->cashier->id,
            'order_number' => 'ORD-CUR-QRIS',
            'status' => 'PAID',
            'total_amount' => 300000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'final_amount' => 300000,
        ]);
        \App\Models\Payment::create([
            'order_id' => $qrisOrder->id,
            'method' => 'QRIS',
            'amount' => 300000,
            'status' => 'SETTLED',
        ]);

        // Pengeluaran Mandiri Rp 150.000 (25.0% dari Gross) -> Nett 75.0%, plus Restock BCA Rp 120.000 (20.0% vs Omset)
        \App\Models\Cashflow::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->owner->id,
            'type' => 'OUTFLOW',
            'category' => 'OPERATIONAL',
            'amount' => 150000,
            'source_account' => 'MANDIRI',
            'transaction_date' => now()->toDateString(),
            'description' => 'Operasional listrik & gas bulanan',
            'is_h_minus_one_deduction' => false,
        ]);

        \App\Models\Cashflow::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->owner->id,
            'type' => 'OUTFLOW',
            'category' => 'RESTOCK_PURCHASE',
            'amount' => 120000,
            'source_account' => 'BCA',
            'transaction_date' => now()->toDateString(),
            'description' => 'Restock bahan utama',
            'is_h_minus_one_deduction' => false,
        ]);

        foreach (['/dashboard', '/backoffice/cashflow'] as $url) {
            $res = $this->actingAs($this->owner)->get($url);
            $res->assertOk();
            $res->assertSee('Grafik &amp; Persentase Pendapatan Bulan Ini', false);
            $res->assertSee('Grafik Omset Harian');
            $res->assertSee('75.0%');
            $res->assertSee('25.0%');
            $res->assertSee('20.0%');
            $res->assertSee('50.0%');
            $res->assertSee('Komposisi Pembayaran Bulan Ini');
        }

        // Uji perbandingan MoM bulan berikutnya (Jan 2027 = Rp 900.000 vs Des 2026 = Rp 600.000 -> +50.0%)
        $nextMonthDate = now()->copy()->addMonthNoOverflow()->startOfMonth()->addDays(2);
        $nextMonthKey = $nextMonthDate->format('Y-m');
        $nextOrder = \App\Models\Order::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->cashier->id,
            'order_number' => 'ORD-NEXT-001',
            'status' => 'PAID',
            'total_amount' => 900000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'final_amount' => 900000,
        ]);
        \Illuminate\Support\Facades\DB::table('orders')->where('id', $nextOrder->id)->update([
            'created_at' => $nextMonthDate,
            'updated_at' => $nextMonthDate,
        ]);

        $this->actingAs($this->owner)
            ->get("/dashboard?month={$nextMonthKey}")
            ->assertOk()
            ->assertSee('+50.0%');

        $this->actingAs($this->owner)
            ->get("/backoffice/cashflow?filter_month={$nextMonthKey}")
            ->assertOk()
            ->assertSee('+50.0%');
    }
}

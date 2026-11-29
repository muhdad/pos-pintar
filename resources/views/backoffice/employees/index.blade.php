<x-app-layout>
    @section('page_title', 'Karyawan & Penggajian Bulanan')

    @php
        $canManagePayroll = auth()->user()?->canManagePayroll();
        $canViewOwnerSplit = auth()->user()?->canViewOwnerSplit();
    @endphp

    <script>
        function employeesManager() {
            return {
                employeeModalOpen: false,
                isEditingEmployee: false,
                employeeFormAction: '{{ route('backoffice.employees.store') }}',
                employeeBaseUrl: '{{ url('/backoffice/employees') }}',
                empName: '',
                empPosition: 'Kasir',
                empPhone: '',
                empDailyRate: '',
                empActive: true,

                payrollModalOpen: false,
                payrollFormAction: '',
                payrollBaseUrl: '{{ url('/backoffice/employees/payrolls') }}',
                payrollEmpName: '',
                payrollDailyRate: 0,
                payrollDaysWorked: 0,
                payrollBonus: 0,
                payrollDeduction: 0,
                payrollNotes: '',

                payModalOpen: false,
                payFormAction: '',
                payEmpName: '',
                payTotalSalary: 0,
                paySourceAccount: 'CASH_DRAWER',

                openCreateEmployee() {
                    this.isEditingEmployee = false;
                    this.employeeFormAction = '{{ route('backoffice.employees.store') }}';
                    this.empName = '';
                    this.empPosition = 'Kasir';
                    this.empPhone = '';
                    this.empDailyRate = '';
                    this.empActive = true;
                    this.employeeModalOpen = true;
                },

                openEditEmployee(emp) {
                    if (!emp || !emp.id) return;
                    this.isEditingEmployee = true;
                    this.employeeFormAction = this.employeeBaseUrl + '/' + emp.id;
                    this.empName = emp.name || '';
                    this.empPosition = emp.position || 'Staf';
                    this.empPhone = emp.phone || '';
                    this.empDailyRate = Number(emp.daily_rate || 0);
                    this.empActive = Boolean(emp.is_active);
                    this.employeeModalOpen = true;
                },

                openEditPayroll(p) {
                    if (!p || !p.id) return;
                    this.payrollFormAction = this.payrollBaseUrl + '/' + p.id;
                    this.payrollEmpName = p.employee ? p.employee.name : 'Karyawan';
                    this.payrollDailyRate = Number(p.daily_rate || 0);
                    this.payrollDaysWorked = Number(p.days_worked || 0);
                    this.payrollBonus = Number(p.bonus || 0);
                    this.payrollDeduction = Number(p.deduction || 0);
                    this.payrollNotes = p.notes || '';
                    this.payrollModalOpen = true;
                },

                openPayModal(p) {
                    if (!p || !p.id) return;
                    this.payFormAction = this.payrollBaseUrl + '/' + p.id + '/pay';
                    this.payEmpName = p.employee ? p.employee.name : 'Karyawan';
                    this.payTotalSalary = Number(p.total_salary || 0);
                    this.paySourceAccount = 'CASH_DRAWER';
                    this.payModalOpen = true;
                },

                get simulatedPayrollTotal() {
                    const base = (Number(this.payrollDaysWorked) || 0) * (Number(this.payrollDailyRate) || 0);
                    return Math.max(0, base + (Number(this.payrollBonus) || 0) - (Number(this.payrollDeduction) || 0));
                }
            };
        }
    </script>

    <div class="space-y-6 max-w-7xl mx-auto" x-data="employeesManager()">

        <!-- Flash Notification -->
        @if (session('status'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs font-bold">✓</span>
                    <span>{{ session('status') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold p-1">✕</button>
            </div>
        @endif

        @if (session('error'))
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-800 text-xs font-medium flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center text-xs font-bold">✕</span>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900 font-bold p-1">✕</button>
            </div>
        @endif

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-800 flex items-center justify-center text-lg shadow-xs">
                    👥
                </span>
                <div>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-800 tracking-tight">
                        Index Karyawan & Gaji Bulanan (Hitungan Harian)
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Gaji dibayarkan per bulan sesuai jumlah hari masuk &times; uang harian, lalu otomatis memotong pendapatan bulan berjalan sebelum split pemilik usaha.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @php
                    $empPrevMonth = \Carbon\Carbon::now()->subMonthNoOverflow()->format('Y-m');
                    $empPrevLabel = \Carbon\Carbon::now()->subMonthNoOverflow()->translatedFormat('M Y');
                @endphp
                <form method="GET" action="{{ route('backoffice.employees.index') }}" class="flex items-center gap-1.5">
                    <input type="month"
                           name="month"
                           value="{{ $periodMonth }}"
                           onchange="this.form.submit()"
                           class="text-xs rounded-xl border-slate-200 bg-white py-2 px-3 font-mono font-semibold text-slate-800 shadow-xs">
                </form>

                @if($periodMonth !== $empPrevMonth)
                    <a href="{{ route('backoffice.employees.index', ['month' => $empPrevMonth]) }}"
                       class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                        &larr; Gajian {{ $empPrevLabel }}
                    </a>
                @else
                    <a href="{{ route('backoffice.employees.index') }}"
                       class="px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-semibold transition">
                        Bulan Ini &rarr;
                    </a>
                @endif

                @if ($canManagePayroll)
                    <a href="{{ route('backoffice.employees.export-excel', ['month' => $periodMonth]) }}"
                       class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 hover:bg-emerald-100 text-xs font-semibold shadow-xs transition flex items-center gap-1.5">
                        <span>Export Excel Gaji</span>
                    </a>

                    <button type="button"
                            @click="openCreateEmployee()"
                            class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-xs transition flex items-center gap-1.5">
                        <span>+ Tambah Karyawan</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- Ringkasan Gaji & Perhitungan Split Pemilik Usaha (Khusus Owner / Superadmin / Finance) -->
        @if ($canViewOwnerSplit)
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700 font-mono">Kalkulasi Potong Gaji & Split Pemilik — {{ $financialSummary['period_label'] }}</span>
                        <h2 class="text-sm font-bold text-slate-800 mt-0.5">Pendapatan Bulan Ini Setelah Restock, Operasional & Gaji Karyawan</h2>
                    </div>
                    <span class="text-[11px] font-mono px-2.5 py-1 rounded-xl bg-slate-100 text-slate-700 font-semibold">
                        Full 1 Bulan = {{ $financialSummary['days_in_month'] }} Hari Kalender
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                        <span class="text-[10px] text-slate-500 block font-semibold">Omset Kotor Bulan Ini</span>
                        <span class="text-sm font-bold text-slate-900 font-mono tabular-nums mt-1 block">
                            Rp {{ number_format($financialSummary['month_revenue'], 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="p-3 rounded-xl bg-rose-50/70 border border-rose-200/70">
                        <span class="text-[10px] text-rose-700 block font-semibold">(-) Pengeluaran Restock</span>
                        <span class="text-sm font-bold text-rose-600 font-mono tabular-nums mt-1 block">
                            -Rp {{ number_format($financialSummary['restock_expense'], 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="p-3 rounded-xl bg-orange-50/70 border border-orange-200/70">
                        <span class="text-[10px] text-orange-700 block font-semibold">(-) Operasional Lain</span>
                        <span class="text-sm font-bold text-orange-600 font-mono tabular-nums mt-1 block">
                            -Rp {{ number_format($financialSummary['operational_expense'], 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="p-3 rounded-xl bg-amber-50/80 border border-amber-200/80">
                        <span class="text-[10px] text-amber-800 block font-semibold">(-) Total Gaji Karyawan</span>
                        <span class="text-sm font-bold text-amber-700 font-mono tabular-nums mt-1 block">
                            -Rp {{ number_format($financialSummary['employee_payroll'], 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="p-3 rounded-xl bg-emerald-50/90 border border-emerald-200">
                        <span class="text-[10px] text-emerald-800 block font-bold">(=) Laba Bersih Siap Split</span>
                        <span class="text-sm font-bold text-emerald-700 font-mono tabular-nums mt-1 block">
                            Rp {{ number_format($financialSummary['net_profit'], 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="p-3 rounded-xl bg-indigo-50/90 border border-indigo-200">
                        <span class="text-[10px] text-indigo-800 block font-bold">Split Pemilik Usaha (50%)</span>
                        <span class="text-sm font-bold text-indigo-700 font-mono tabular-nums mt-1 block">
                            Rp {{ number_format($financialSummary['split_investor'], 0, ',', '.') }}
                        </span>
                        <span class="text-[9px] text-indigo-600 block mt-0.5">Pengelola 50%: Rp {{ number_format($financialSummary['split_pengelola'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Absensi Harian Cepat (Bisa digunakan Manager & Owner/Finance) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Checklist Absensi Harian Karyawan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Klik kehadiran hari ini untuk otomatis menambah hitungan hari masuk pada gaji bulan tersebut.</p>
                </div>
                <form method="GET" action="{{ route('backoffice.employees.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="month" value="{{ $periodMonth }}">
                    <label class="text-xs font-semibold text-slate-600">Tanggal Absen:</label>
                    <input type="date"
                           name="attendance_date"
                           value="{{ $attendanceDate }}"
                           onchange="this.form.submit()"
                           class="text-xs rounded-xl border-slate-200 py-1.5 px-3 font-mono text-slate-800">
                </form>
            </div>

            @if ($employees->where('is_active', true)->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($employees->where('is_active', true) as $emp)
                        @php
                            $att = $todayAttendances->get($emp->id);
                            $attStatus = $att?->status;
                        @endphp
                        <div class="p-3.5 rounded-xl border {{ $attStatus === 'PRESENT' ? 'bg-emerald-50/70 border-emerald-200' : ($attStatus === 'HALF_DAY' ? 'bg-amber-50/70 border-amber-200' : ($attStatus === 'ABSENT' ? 'bg-rose-50/60 border-rose-200' : 'bg-slate-50/70 border-slate-200')) }} flex flex-col justify-between gap-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="font-bold text-xs text-slate-800 block truncate">{{ $emp->name }}</span>
                                    <span class="text-[11px] text-slate-500">{{ $emp->position }}</span>
                                </div>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0 {{ $attStatus === 'PRESENT' ? 'bg-emerald-100 text-emerald-800' : ($attStatus === 'HALF_DAY' ? 'bg-amber-100 text-amber-800' : ($attStatus === 'ABSENT' ? 'bg-rose-100 text-rose-700' : 'bg-slate-200 text-slate-600')) }}">
                                    {{ $attStatus === 'PRESENT' ? 'HADIR' : ($attStatus === 'HALF_DAY' ? '1/2 HARI' : ($attStatus === 'ABSENT' ? 'LIBUR/ABSEN' : 'BELUM DIISI')) }}
                                </span>
                            </div>

                            <div class="grid grid-cols-3 gap-1.5">
                                <form method="POST" action="{{ route('backoffice.employees.attendance', $emp->id) }}">
                                    @csrf
                                    <input type="hidden" name="work_date" value="{{ $attendanceDate }}">
                                    <input type="hidden" name="status" value="PRESENT">
                                    <button type="submit"
                                            class="w-full py-1.5 rounded-lg text-[11px] font-bold border transition {{ $attStatus === 'PRESENT' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-emerald-700 border-emerald-200 hover:bg-emerald-50' }}">
                                        ✓ Hadir
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('backoffice.employees.attendance', $emp->id) }}">
                                    @csrf
                                    <input type="hidden" name="work_date" value="{{ $attendanceDate }}">
                                    <input type="hidden" name="status" value="HALF_DAY">
                                    <button type="submit"
                                            class="w-full py-1.5 rounded-lg text-[11px] font-bold border transition {{ $attStatus === 'HALF_DAY' ? 'bg-amber-500 text-white border-amber-500' : 'bg-white text-amber-700 border-amber-200 hover:bg-amber-50' }}">
                                        ½ Hari
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('backoffice.employees.attendance', $emp->id) }}">
                                    @csrf
                                    <input type="hidden" name="work_date" value="{{ $attendanceDate }}">
                                    <input type="hidden" name="status" value="ABSENT">
                                    <button type="submit"
                                            class="w-full py-1.5 rounded-lg text-[11px] font-bold border transition {{ $attStatus === 'ABSENT' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-rose-700 border-rose-200 hover:bg-rose-50' }}">
                                        ✕ Absen
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-6 text-xs text-slate-400">
                    Belum ada karyawan aktif terdaftar.
                </div>
            @endif
        </div>

        <!-- Rekap Gaji Bulanan (Tampilan Kartu Ramah Tablet & HP < md) -->
        <div class="block md:hidden space-y-3">
            <div class="flex items-center justify-between px-1">
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">
                    Rekap Gaji ({{ $financialSummary['period_label'] }})
                </h3>
                @if ($canViewOwnerSplit)
                    <span class="text-xs font-bold text-emerald-700 font-mono">
                        Rp {{ number_format($financialSummary['employee_payroll'], 0, ',', '.') }}
                    </span>
                @endif
            </div>

            @forelse ($payrolls as $p)
                @php
                    $daysFormatted = fmod((float) $p->days_worked, 1.0) == 0.0
                        ? (int) $p->days_worked
                        : (float) $p->days_worked;
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs space-y-3 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-bold text-sm text-slate-800">{{ $p->employee?->name ?? 'Karyawan' }}</div>
                            <div class="text-[11px] text-slate-500">
                                {{ $p->employee?->position ?? '-' }}
                                @if ($canViewOwnerSplit)
                                    • <span class="font-mono font-semibold">Rp {{ number_format($p->daily_rate, 0, ',', '.') }}/hr</span>
                                @endif
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $p->status === 'PAID' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                            {{ $p->status === 'PAID' ? 'SUDAH DIBAYAR' : 'BELUM DIBAYAR' }}
                        </span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] text-slate-500 block">Hari Masuk</span>
                            <span class="font-mono font-bold text-slate-800">{{ $daysFormatted }} / {{ $financialSummary['days_in_month'] }} hari</span>
                        </div>
                        @if ($canViewOwnerSplit)
                            <div class="text-right">
                                <span class="text-[10px] text-slate-500 block">Total Gaji</span>
                                <span class="font-mono font-bold text-sm text-emerald-700">Rp {{ number_format($p->total_salary, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>

                    @if ($canManagePayroll)
                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                            @if ($p->status !== 'PAID')
                                <form method="POST" action="{{ route('backoffice.employees.payrolls.full-month', $p->id) }}">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold">
                                        Full {{ $financialSummary['days_in_month'] }}hr
                                    </button>
                                </form>
                                <button type="button" @click="openEditPayroll({{ Js::from($p) }})"
                                        class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-semibold">
                                    Atur Hari
                                </button>
                                <button type="button" @click="openPayModal({{ Js::from($p) }})"
                                        class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-[11px] font-bold">
                                    Bayar
                                </button>
                            @endif
                            @if ($p->employee)
                                <button type="button" @click="openEditEmployee({{ Js::from($p->employee) }})"
                                        class="px-2.5 py-1.5 rounded-xl bg-white text-slate-700 border border-slate-300 text-[11px] font-semibold">
                                    ✎ Edit
                                </button>
                                <form method="POST"
                                      action="{{ route('backoffice.employees.destroy', $p->employee->id) }}"
                                      onsubmit="return confirm('Hapus data karyawan ini secara permanen?')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="month" value="{{ $periodMonth }}">
                                    <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-semibold">
                                        🗑 Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200/80 p-8 text-center text-xs text-slate-400">
                    Belum ada data karyawan.
                </div>
            @endforelse
        </div>

        <!-- Index Rekap Gaji Bulanan Karyawan (Tabel Desktop >= md) -->
        <div class="hidden md:block bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                <div>
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">
                        Rekap Gaji Bulanan ({{ $financialSummary['period_label'] }})
                    </h3>
                    <span class="text-[11px] text-slate-500">Total Gaji = Jumlah Hari Masuk &times; Uang Harian (+ Bonus - Potongan)</span>
                </div>
                @if ($canViewOwnerSplit)
                    <span class="text-xs font-bold text-slate-700 font-mono">
                        Total: Rp {{ number_format($financialSummary['employee_payroll'], 0, ',', '.') }}
                    </span>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-left text-xs">
                    <thead>
                        <tr class="text-slate-500 font-semibold border-b border-slate-200/80 bg-slate-50/60 text-[11px]">
                            <th class="py-3 px-4">Nama & Jabatan</th>
                            <th class="py-3 px-3 text-right">Uang Harian</th>
                            <th class="py-3 px-3 text-center">Hari Masuk</th>
                            <th class="py-3 px-3 text-right">Bonus / Potongan</th>
                            <th class="py-3 px-3 text-right">Total Gaji Bulan Ini</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            @if ($canManagePayroll)
                                <th class="py-3 px-4 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($payrolls as $p)
                            @php
                                $daysFormatted = fmod((float) $p->days_worked, 1.0) == 0.0
                                    ? (int) $p->days_worked
                                    : (float) $p->days_worked;
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-800">{{ $p->employee?->name ?? 'Karyawan' }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $p->employee?->position ?? '-' }}
                                        @if ($p->employee?->phone)
                                            • <span class="font-mono">{{ $p->employee->phone }}</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="py-3 px-3 text-right font-mono tabular-nums font-semibold text-slate-700">
                                    @if ($canViewOwnerSplit)
                                        Rp {{ number_format($p->daily_rate, 0, ',', '.') }}/hr
                                    @else
                                        <span class="text-slate-400">••••</span>
                                    @endif
                                </td>

                                <td class="py-3 px-3 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 font-mono font-bold text-slate-800">
                                            {{ $daysFormatted }} / {{ $financialSummary['days_in_month'] }} hr
                                        </span>
                                        @if ($canManagePayroll && $p->status !== 'PAID')
                                            <form method="POST" action="{{ route('backoffice.employees.payrolls.full-month', $p->id) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[10px] font-bold transition"
                                                        title="Set masuk penuh 1 bulan ({{ $financialSummary['days_in_month'] }} hari)">
                                                    Full {{ $financialSummary['days_in_month'] }}hr
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>

                                <td class="py-3 px-3 text-right font-mono text-[11px]">
                                    @if ($canViewOwnerSplit)
                                        @if ((float)$p->bonus > 0)
                                            <span class="text-emerald-700 block">+Rp {{ number_format($p->bonus, 0, ',', '.') }}</span>
                                        @endif
                                        @if ((float)$p->deduction > 0)
                                            <span class="text-rose-600 block">-Rp {{ number_format($p->deduction, 0, ',', '.') }}</span>
                                        @endif
                                        @if ((float)$p->bonus == 0 && (float)$p->deduction == 0)
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>

                                <td class="py-3 px-3 text-right font-mono tabular-nums font-bold text-sm text-emerald-700">
                                    @if ($canViewOwnerSplit)
                                        Rp {{ number_format($p->total_salary, 0, ',', '.') }}
                                    @else
                                        <span class="text-slate-400">••••</span>
                                    @endif
                                </td>

                                <td class="py-3 px-3 text-center">
                                    @if ($p->status === 'PAID')
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            SUDAH DIBAYAR
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            BELUM DIBAYAR
                                        </span>
                                    @endif
                                </td>

                                @if ($canManagePayroll)
                                    <td class="py-3 px-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            @if ($p->status !== 'PAID')
                                                <button type="button"
                                                        @click="openEditPayroll({{ Js::from($p) }})"
                                                        class="px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-semibold">
                                                    Atur Hari
                                                </button>
                                                <button type="button"
                                                        @click="openPayModal({{ Js::from($p) }})"
                                                        class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold">
                                                    Bayar Gaji
                                                </button>
                                            @endif
                                            @if ($p->employee)
                                                <button type="button"
                                                        @click="openEditEmployee({{ Js::from($p->employee) }})"
                                                        class="px-2 py-1 rounded-lg bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-semibold"
                                                        title="Edit Data & Uang Harian Karyawan">
                                                    Edit
                                                </button>
                                                <form method="POST"
                                                      action="{{ route('backoffice.employees.destroy', $p->employee->id) }}"
                                                      onsubmit="return confirm('Hapus data karyawan ini secara permanen?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="month" value="{{ $periodMonth }}">
                                                    <button type="submit"
                                                            class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition"
                                                            title="Hapus Karyawan">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManagePayroll ? 7 : 6 }}" class="py-10 text-center text-xs text-slate-400">
                                    Belum ada data karyawan. Klik "+ Tambah Karyawan" untuk mulai mencatat upah harian karyawan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Daftar Master Karyawan (Semua Karyawan Aktif & Nonaktif — Edit & Hapus Selalu Mudah Diakses) -->
        @if ($canManagePayroll && $employees->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <div>
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">Daftar Master Karyawan</h3>
                        <span class="text-[11px] text-slate-500">Kelola data, status aktif/nonaktif, uang harian, atau hapus karyawan</span>
                    </div>
                    <span class="text-xs font-mono font-semibold text-slate-500">{{ $employees->count() }} Orang</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($employees as $emp)
                        <div class="p-3.5 rounded-xl border {{ $emp->is_active ? 'border-slate-200 bg-slate-50/50' : 'border-slate-200/70 bg-slate-100/70 opacity-80' }} flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-xs text-slate-800 truncate">{{ $emp->name }}</span>
                                    @if (!$emp->is_active)
                                        <span class="text-[9px] px-1.5 py-0.2 rounded bg-slate-200 text-slate-600 font-semibold">Nonaktif</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $emp->position }} • <span class="font-mono font-semibold text-slate-700">Rp {{ number_format($emp->daily_rate, 0, ',', '.') }}/hr</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button"
                                        @click="openEditEmployee({{ Js::from($emp) }})"
                                        class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-[11px] font-semibold transition">
                                    Edit
                                </button>
                                <form method="POST"
                                      action="{{ route('backoffice.employees.destroy', $emp->id) }}"
                                      onsubmit="return confirm('Hapus data karyawan ini secara permanen?')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="month" value="{{ $periodMonth }}">
                                    <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-[11px] font-semibold transition">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Modal Tambah / Edit Karyawan -->
        @if ($canManagePayroll)
            <div x-show="employeeModalOpen" x-cloak class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 backdrop-blur-xs">
                <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-xl border border-slate-200 space-y-4" @click.outside="employeeModalOpen = false">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-800" x-text="isEditingEmployee ? 'Edit Karyawan & Uang Harian' : 'Tambah Karyawan Baru'"></h3>
                        <button type="button" @click="employeeModalOpen = false" class="text-slate-400 hover:text-slate-800 font-bold">✕</button>
                    </div>

                    <form :action="employeeFormAction" method="POST" class="space-y-3.5 text-xs">
                        @csrf
                        <input type="hidden" name="_method" :value="isEditingEmployee ? 'PUT' : 'POST'">
                        <input type="hidden" name="month" value="{{ $periodMonth }}">

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nama Karyawan <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" x-model="empName" required placeholder="Contoh: Budi Santoso"
                                   class="w-full rounded-xl border-slate-200 py-2 px-3 text-xs">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Jabatan <span class="text-rose-500">*</span></label>
                                <input type="text" name="position" x-model="empPosition" required placeholder="Koki / Kasir / Pelayan"
                                       class="w-full rounded-xl border-slate-200 py-2 px-3 text-xs">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">No. HP</label>
                                <input type="text" name="phone" x-model="empPhone" placeholder="0812..."
                                       class="w-full rounded-xl border-slate-200 py-2 px-3 text-xs font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Uang Harian (Rp per hari masuk) <span class="text-rose-500">*</span></label>
                            <input type="number" name="daily_rate" x-model="empDailyRate" min="0" step="any" required placeholder="Contoh: 80000"
                                   class="w-full rounded-xl border-slate-200 py-2 px-3 text-sm font-mono font-bold">
                            <span class="text-[10px] text-slate-400 block mt-1">
                                Jika masuk full {{ $financialSummary['days_in_month'] }} hari = Rp <span x-text="((Number(empDailyRate) || 0) * {{ $financialSummary['days_in_month'] }}).toLocaleString('id-ID')"></span>/bulan
                            </span>
                        </div>

                        <label class="flex items-center gap-2 cursor-pointer pt-1">
                            <input type="checkbox" name="is_active" value="1" x-model="empActive" class="rounded text-emerald-600">
                            <span class="font-semibold text-slate-700">Karyawan Aktif</span>
                        </label>

                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" @click="employeeModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Edit Hari Masuk & Bonus/Potongan -->
            <div x-show="payrollModalOpen" x-cloak class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 backdrop-blur-xs">
                <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-xl border border-slate-200 space-y-4" @click.outside="payrollModalOpen = false">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Atur Hari Masuk: <span x-text="payrollEmpName"></span></h3>
                            <span class="text-[11px] text-slate-500">Uang Harian: Rp <span x-text="Number(payrollDailyRate).toLocaleString('id-ID')"></span></span>
                        </div>
                        <button type="button" @click="payrollModalOpen = false" class="text-slate-400 hover:text-slate-800 font-bold">✕</button>
                    </div>

                    <form :action="payrollFormAction" method="POST" class="space-y-3.5 text-xs">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Jumlah Hari Masuk (Maks {{ $financialSummary['days_in_month'] }} hari)</label>
                            <input type="number" name="days_worked" x-model.number="payrollDaysWorked" min="0" max="{{ $financialSummary['days_in_month'] }}" step="0.5" required
                                   class="w-full rounded-xl border-slate-200 py-2 px-3 text-sm font-mono font-bold">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Bonus / Lembur (Rp)</label>
                                <input type="number" name="bonus" x-model.number="payrollBonus" min="0" step="any"
                                       class="w-full rounded-xl border-slate-200 py-2 px-3 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Potongan / Kasbon (Rp)</label>
                                <input type="number" name="deduction" x-model.number="payrollDeduction" min="0" step="any"
                                       class="w-full rounded-xl border-slate-200 py-2 px-3 text-xs font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Catatan</label>
                            <input type="text" name="notes" x-model="payrollNotes" placeholder="Catatan absensi / kasbon..."
                                   class="w-full rounded-xl border-slate-200 py-2 px-3 text-xs">
                        </div>

                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between">
                            <span class="font-bold text-emerald-900">Estimasi Total Gaji:</span>
                            <span class="text-sm font-bold text-emerald-700 font-mono" x-text="'Rp ' + simulatedPayrollTotal.toLocaleString('id-ID')"></span>
                        </div>

                        <div class="pt-2 flex justify-end gap-2">
                            <button type="button" @click="payrollModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">Simpan Gaji</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Bayar Gaji -->
            <div x-show="payModalOpen" x-cloak class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 backdrop-blur-xs">
                <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-xl border border-slate-200 space-y-4" @click.outside="payModalOpen = false">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-800">Konfirmasi Pembayaran Gaji</h3>
                        <button type="button" @click="payModalOpen = false" class="text-slate-400 hover:text-slate-800 font-bold">✕</button>
                    </div>

                    <form :action="payFormAction" method="POST" class="space-y-3.5 text-xs">
                        @csrf
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                            <div class="text-slate-500">Karyawan: <strong class="text-slate-800" x-text="payEmpName"></strong></div>
                            <div class="text-slate-500">Total Gaji: <strong class="text-emerald-700 font-mono text-sm" x-text="'Rp ' + Number(payTotalSalary).toLocaleString('id-ID')"></strong></div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Sumber Dana Pembayaran</label>
                            <select name="source_account" x-model="paySourceAccount" class="w-full rounded-xl border-slate-200 py-2 px-3 text-xs bg-white">
                                <option value="CASH_DRAWER">Laci Kasir (Cash Drawer)</option>
                                <option value="BANK_ACCOUNT">Transfer Bank</option>
                                <option value="PETTY_CASH">Kas Kecil (Petty Cash)</option>
                            </select>
                        </div>

                        <p class="text-[11px] text-slate-500">
                            Setelah dibayar, transaksi gaji otomatis tercatat ke Arus Kas & tidak akan dihitung ganda pada pemotongan split.
                        </p>

                        <div class="flex justify-end gap-2 pt-1">
                            <button type="button" @click="payModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">Bayar Sekarang</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>

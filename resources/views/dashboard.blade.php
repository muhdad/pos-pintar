<x-app-layout>
    @section('page_title', 'Dashboard Eksekutif')

    <!-- Flash Status Notification -->
    @if (session('status'))
        <div class="mb-4 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs font-bold">✓</span>
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold p-1">✕</button>
        </div>
    @endif

    <div x-data="{
        modalAwalOpen: false,
        topupBcaOpen: false,
        modalCategory: 'CAPITAL_IN',
        modalAccount: 'BCA',
        modalTitle: 'Catat Modal / Saldo Rekening',
        modalDesc: 'Modal awal belanja di rekening BCA',
        openCapitalModal(account = 'BCA', category = 'CAPITAL_IN', title = 'Catat Modal / Saldo Rekening', desc = 'Modal awal belanja di rekening BCA') {
            this.modalAccount = account;
            this.modalCategory = category;
            this.modalTitle = title;
            this.modalDesc = desc;
            this.modalAwalOpen = true;
        }
    }" class="space-y-6">
        <!-- 1. Standard Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-slate-800 tracking-tight">
                    Soto Lamongan Lestari — Ringkasan Kas & Bagi Hasil
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Rekening BCA (Modal &amp; Restock) &bull; Rekening Mandiri (Omset, Gaji Bulanan, Topup BCA, &amp; Split Pemilik).
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <!-- Filter Periode Bulan (Mulai Tanggal 1) + Shortcut Bulan Lalu -->
                @php
                    $prevMonthKey = \Carbon\Carbon::now()->subMonthNoOverflow()->format('Y-m');
                    $prevMonthLabel = \Carbon\Carbon::now()->subMonthNoOverflow()->translatedFormat('M Y');
                @endphp
                <div class="flex items-center gap-1.5">
                    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-1.5 bg-white px-2.5 py-1.5 rounded-xl border border-slate-200 shadow-xs">
                        <span class="text-[10px] font-bold text-slate-400 uppercase">Buku:</span>
                        <input type="month"
                               name="month"
                               value="{{ $selectedMonth ?? date('Y-m') }}"
                               onchange="this.form.submit()"
                               class="border-0 p-0 text-xs font-mono font-bold text-slate-800 focus:ring-0 bg-transparent"
                               title="Pilih periode bulan (dimulai per tanggal 1)">
                    </form>
                    @if(($selectedMonth ?? date('Y-m')) !== $prevMonthKey)
                        <a href="{{ route('dashboard', ['month' => $prevMonthKey]) }}"
                           class="px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold transition"
                           title="Lihat laporan tutup buku bulan lalu">
                            📅 {{ $prevMonthLabel }}
                        </a>
                    @else
                        <a href="{{ route('dashboard') }}"
                           class="px-2.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-semibold transition">
                            Bulan Ini
                        </a>
                    @endif
                </div>

                @if(auth()->user()?->canViewOwnerSplit())
                <button type="button"
                        @click="openCapitalModal('BCA', 'CAPITAL_IN', 'Catat Modal Awal (Rekening BCA)', 'Modal awal belanja di rekening BCA')"
                        class="px-3 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-semibold text-xs transition flex items-center gap-1.5 shadow-xs">
                    <span>+ Modal BCA</span>
                </button>
                <button type="button"
                        @click="topupBcaOpen = true"
                        class="px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs transition flex items-center gap-1.5 shadow-xs">
                    <span>Topup BCA</span>
                </button>

                <a href="{{ route('backoffice.dashboard.export-excel', ['month' => $selectedMonth ?? date('Y-m')]) }}"
                   class="px-3 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs border border-slate-200 transition flex items-center gap-1.5 shadow-xs">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Export Excel</span>
                </a>
                @endif

                <a href="{{ route('backoffice.restock') }}"
                   class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold text-xs transition flex items-center gap-1.5 shadow-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                    </svg>
                    <span>Catat Restock</span>
                </a>

                @if(auth()->user()?->canAccessPos())
                <a href="{{ route('pos.index') }}"
                   class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-xs transition flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    <span>Buka Kasir POS</span>
                </a>
                @endif
            </div>
        </div>

        <!-- 2. Saldo 2 Rekening (BCA Modal/Belanja vs Mandiri Omset/Gaji/Split) & 5 Pilar Keuangan -->
        @php
            $canOwner = auth()->user()?->canViewOwnerSplit();
            $periodLabel = $periodDisplay ?? $periodStart;
            $modalData = $accountCapitalSummary['modal'] ?? ['total' => $monthModalAwal ?? 0, 'capital_only' => 0, 'topup_from_mandiri' => 0, 'today' => $todayModalAwal ?? 0, 'history' => collect()];
            $balanceData = $accountCapitalSummary['balances'] ?? ['bca' => 0, 'bca_modal_in' => 0, 'bca_topup_in' => 0, 'bca_outflow' => 0, 'mandiri' => 0, 'mandiri_pos_sales' => 0, 'mandiri_inflow_manual' => 0, 'mandiri_salary_out' => 0, 'mandiri_operational_out' => 0, 'mandiri_topup_bca_out' => 0, 'mandiri_withdrawal_out' => 0, 'mandiri_outflow' => 0, 'total' => 0];
            $modalTotalAllTime = (float) ($modalData['total'] ?? 0);
            $bcaBalance = (float) ($balanceData['bca'] ?? 0);
            $mandiriBalance = (float) ($balanceData['mandiri'] ?? 0);
            $monthNettNum = (float) ($monthNetRevenue ?? 0);
        @endphp

        @if($canOwner)
        <!-- HERO HIGHLIGHT: TOTAL SALDO (BCA + MANDIRI) + RINCIAN 2 REKENING -->
        <div class="rounded-2xl bg-gradient-to-br from-emerald-600 via-emerald-600 to-teal-700 p-4 sm:p-5 shadow-md text-white space-y-4">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                <!-- Left: Highlight Total Saldo Utama -->
                <div class="lg:col-span-5 space-y-1.5">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/15 backdrop-blur-xs text-[10px] font-bold uppercase tracking-wider text-emerald-50">
                        <span class="w-2 h-2 rounded-full bg-emerald-200 animate-pulse"></span>
                        <span>Total Saldo (BCA + Mandiri)</span>
                    </div>
                    <div class="font-mono tabular-nums text-3xl sm:text-4xl font-extrabold tracking-tight text-white">
                        Rp{{ number_format(max(0, $balanceData['total'] ?? 0), 0, ',', '.') }}
                    </div>
                    <p class="text-[11px] text-emerald-50/90 leading-relaxed">
                        Total uang usaha gabungan Rekening BCA (Belanja) + Rekening Mandiri (Omset) sejak 1 Des 2026.
                    </p>
                    <div class="pt-1 flex flex-wrap items-center gap-2">
                        <a href="{{ route('backoffice.cashflow.index') }}"
                           class="px-3 py-1.5 rounded-xl bg-white text-emerald-700 hover:bg-emerald-50 text-[11px] font-bold shadow-xs transition inline-flex items-center gap-1">
                            <span>Buka Buku Arus Kas</span> &rarr;
                        </a>
                        <a href="#bagi-hasil"
                           class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-[11px] font-semibold transition">
                            Lihat Split 50:50
                        </a>
                    </div>
                </div>

                <!-- Right: 2 Rekening Utama (Putih Cerah Biar Mudah Dibaca) -->
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-3 text-slate-800">
                    <div class="bg-white rounded-xl border {{ $bcaBalance <= 0 ? 'border-rose-300 ring-2 ring-rose-300/60' : 'border-white/80' }} p-3.5 shadow-sm flex flex-col justify-between gap-2">
                        <div>
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700">Saldo Rekening BCA (Modal &amp; Belanja)</span>
                                <span class="w-2 h-2 rounded-full {{ $bcaBalance > 0 ? 'bg-indigo-500' : 'bg-rose-500' }} shrink-0"></span>
                            </div>
                            <div class="mt-1 font-mono tabular-nums text-xl sm:text-2xl font-bold {{ $bcaBalance > 0 ? 'text-slate-900' : 'text-rose-600' }}">
                                Rp{{ number_format(max(0, $bcaBalance), 0, ',', '.') }}
                            </div>
                            <span class="text-[10px] text-slate-500 block mt-0.5 leading-relaxed">
                                Modal Rp{{ number_format($balanceData['bca_modal_in'] ?? 0, 0, ',', '.') }}
                                + Topup Rp{{ number_format($balanceData['bca_topup_in'] ?? 0, 0, ',', '.') }}
                                &minus; Restock Rp{{ number_format($balanceData['bca_outflow'] ?? 0, 0, ',', '.') }}
                                @if($bcaBalance <= 0)
                                    &bull; <strong class="text-rose-600">Kurang Rp{{ number_format(abs($bcaBalance), 0, ',', '.') }}</strong>
                                @endif
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 pt-1.5 border-t border-slate-100">
                            <button type="button"
                                    @click="openCapitalModal('BCA', 'CAPITAL_IN', 'Isi Modal ke Rekening BCA', 'Suntik modal belanja di rekening BCA')"
                                    class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-bold transition">
                                + Isi Modal BCA
                            </button>
                            <button type="button"
                                    @click="topupBcaOpen = true"
                                    class="px-2.5 py-1 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold transition">
                                Topup dari Mandiri &rarr;
                            </button>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl border border-white/80 p-3.5 shadow-sm flex flex-col justify-between gap-2">
                        <div>
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Saldo Rekening Mandiri (Omset &amp; Split)</span>
                                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                            </div>
                            <div class="mt-1 font-mono tabular-nums text-xl sm:text-2xl font-bold {{ $mandiriBalance >= 0 ? 'text-slate-900' : 'text-amber-700' }}">
                                Rp{{ number_format(max(0, $mandiriBalance), 0, ',', '.') }}
                            </div>
                            <span class="text-[10px] text-slate-500 block mt-0.5 leading-relaxed">
                                Omset Rp{{ number_format(($balanceData['mandiri_pos_sales'] ?? 0) + ($balanceData['mandiri_inflow_manual'] ?? 0), 0, ',', '.') }}
                                &minus; Gaji/Ops/Topup Rp{{ number_format($balanceData['mandiri_outflow'] ?? 0, 0, ',', '.') }}
                                @if($mandiriBalance < 0)
                                    &bull; <strong class="text-amber-700">Kurang Rp{{ number_format(abs($mandiriBalance), 0, ',', '.') }}</strong>
                                @endif
                            </span>
                        </div>
                        <div class="flex items-center justify-between pt-1.5 border-t border-slate-100 text-[11px]">
                            <span class="text-slate-500">Topup ke BCA: <strong class="font-mono text-slate-700">Rp{{ number_format($balanceData['mandiri_topup_bca_out'] ?? 0, 0, ',', '.') }}</strong></span>
                            <button type="button"
                                    @click="openCapitalModal('MANDIRI', 'OTHER_INCOME', 'Input Saldo Rekening Mandiri', 'Saldo awal / masuk ke rekening Mandiri')"
                                    class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-bold transition">
                                + Isi Mandiri
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- EASY NAVIGATION BAR: Lompat Cepat Antar Bagian & Halaman -->
        <div class="bg-white rounded-2xl border border-slate-200/80 px-3 py-2.5 shadow-xs flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-1.5">Navigasi Cepat:</span>
                <a href="#ringkasan-harian" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition">1. Omset &amp; Restock</a>
                <a href="#bagi-hasil" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-[11px] transition">2. Nett &amp; Split 50:50</a>
                <a href="#grafik-bulanan" class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold text-[11px] transition">3. Grafik &amp; % Bulan Ini</a>
                <a href="#catatan-modal" class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 font-semibold text-[11px] transition">4. Riwayat Modal</a>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('backoffice.restock') }}" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-[11px] transition">+ Catat Restock</a>
                <a href="{{ route('backoffice.employees.index', ['month' => $selectedMonth ?? date('Y-m')]) }}" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-semibold text-[11px] transition">Bayar Gaji Staf</a>
                <a href="{{ route('backoffice.orders') }}" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition">Riwayat Order</a>
            </div>
        </div>
        @endif

        <div id="ringkasan-harian" class="grid grid-cols-1 sm:grid-cols-2 {{ $canOwner ? 'xl:grid-cols-4' : 'lg:grid-cols-3' }} gap-3.5 scroll-mt-4">
            <!-- 1. Omset Hari Ini (Mandiri) -->
            <div class="bg-white rounded-2xl border border-emerald-200/80 p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Omset Hari Ini</span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700">Mandiri</span>
                    </div>
                    <div class="mt-2 font-mono tabular-nums text-xl sm:text-2xl font-bold text-slate-900">
                        Rp{{ number_format($todayRevenue ?? 0, 0, ',', '.') }}
                    </div>
                    <div class="mt-1 flex items-center gap-2 text-[11px] text-slate-500">
                        <span>{{ $metrics['financial']['transactions'] ?? 0 }} transaksi</span>
                        <span>&bull;</span>
                        <span>Tunai Rp{{ number_format($cashflowMetrics['omzet_hari_ini_cash'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>
                <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">Gross Bulan Ini:</span>
                    <span class="font-mono font-bold text-emerald-700">Rp{{ number_format($monthRevenue ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 3. Restock Hari Ini (BCA) -->
            <div class="bg-white rounded-2xl border border-rose-200/80 p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Restock Hari Ini</span>
                        <a href="{{ route('backoffice.restock') }}" class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 transition">BCA</a>
                    </div>
                    <div class="mt-2 font-mono tabular-nums text-xl sm:text-2xl font-bold text-rose-600">
                        Rp{{ number_format($todayRestockExpense ?? 0, 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-slate-500 mt-1 block">Potong saldo Rekening BCA</span>
                </div>
                <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">Restock Bulan Ini:</span>
                    <span class="font-mono font-bold text-rose-600">Rp{{ number_format($monthRestockExpense ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            @if($canOwner)
            <!-- 4. Bayar Gaji (Mandiri) -->
            <div class="bg-white rounded-2xl border border-amber-200/80 p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Bayar Gaji</span>
                        <a href="{{ route('backoffice.employees.index', ['month' => $selectedMonth ?? date('Y-m')]) }}" class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 transition">Mandiri</a>
                    </div>
                    <div class="mt-2 font-mono tabular-nums text-xl sm:text-2xl font-bold text-amber-700">
                        Rp{{ number_format($monthEmployeePayroll ?? 0, 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-slate-500 mt-1 block">
                        Hitung harian, bayar bulanan ({{ $periodLabel->translatedFormat('M Y') }})
                    </span>
                </div>
                <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">Sudah Dibayar:</span>
                    <span class="font-mono font-bold text-emerald-700">Rp{{ number_format($monthPayrollPaid ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 5. Nett & Gross (Rekening Mandiri) -->
            <div class="bg-emerald-50/70 rounded-2xl border border-emerald-300/80 p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Nett &amp; Gross</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-white text-emerald-700 border border-emerald-200">Mandiri</span>
                    </div>
                    <div class="mt-2 font-mono tabular-nums text-xl sm:text-2xl font-bold {{ $monthNettNum >= 0 ? 'text-emerald-800' : 'text-amber-700' }}">
                        Rp{{ number_format(max(0, $monthNettNum), 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-emerald-900/75 mt-1 block">
                        Nett Mandiri (Gross Rp{{ number_format($monthRevenue ?? 0, 0, ',', '.') }})
                    </span>
                </div>
                <div class="mt-3 pt-2 border-t border-emerald-200/70 flex items-center justify-between text-[11px]">
                    <span class="text-emerald-900/70 font-medium">Split Owner (50%):</span>
                    <span class="font-mono font-bold text-emerald-800">Rp{{ number_format($splitBillMonth['share_investor'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            @else
            <!-- Ringkasan Periode untuk Role Non-Owner (Tanpa Split Pemilik / Nominal Gaji) -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Omset Periode ({{ $periodLabel->translatedFormat('M Y') }})</span>
                    <div class="mt-2 font-mono tabular-nums text-xl sm:text-2xl font-bold text-slate-900">
                        Rp{{ number_format($monthRevenue ?? 0, 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-slate-500 mt-1 block">{{ number_format($monthOrdersCount ?? 0, 0, ',', '.') }} pesanan selesai</span>
                </div>
                <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">Rata-rata/hari:</span>
                    <span class="font-mono font-bold text-slate-700">Rp{{ number_format($avgDailyRevenue ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            @endif
        </div>

        @if($canOwner)
        <!-- 3. Ringkasan Hari Ini (Modal Awal -> Nett/Gross) & Perhitungan Bagi Hasil Bulanan -->
        <div id="bagi-hasil" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4 scroll-mt-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Perhitungan Bagi Hasil (Mandiri: Omset &minus; Gaji &amp; Ops &bull; BCA: Modal &amp; Belanja)
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Belanja/Restock memotong saldo BCA. Omset, Gaji Bulanan, Operasional, &amp; Topup BCA (saat BCA habis) dihitung di Rekening Mandiri mulai tgl 1 {{ $periodLabel->translatedFormat('F Y') }}.
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="topupBcaOpen = true" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition shadow-xs">
                        Topup BCA dari Mandiri
                    </button>
                    <a href="{{ route('backoffice.dashboard.export-excel', ['month' => $selectedMonth ?? date('Y-m')]) }}"
                       class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs">
                        Unduh Laporan (.xls)
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Box A: Rekening BCA (Modal vs Restock) & Ringkasan Hari Ini -->
                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between font-bold text-slate-800 border-b border-slate-200/80 pb-2">
                        <span>1. Rekening BCA (Modal &amp; Restock) &amp; Kas Hari Ini</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-200">Harian</span>
                    </div>

                    <div class="flex justify-between">
                        <span class="text-slate-600 font-medium">Total Modal + Topup Masuk ke BCA:</span>
                        <span class="font-mono font-bold text-sky-700">Rp{{ number_format($modalTotalAllTime, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-rose-600">
                        <span>Pengeluaran Restock Hari Ini (BCA):</span>
                        <span class="font-mono font-bold">Rp{{ number_format($todayRestockExpense ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-indigo-800 border-b border-slate-200/70 pb-2">
                        <span>Sisa Saldo Rekening BCA Saat Ini:</span>
                        <span class="font-mono">Rp{{ number_format(max(0, $bcaBalance), 0, ',', '.') }}</span>
                    </div>

                    <div class="flex justify-between pt-1">
                        <span class="text-slate-600">Omset Hari Ini / Gross (Mandiri):</span>
                        <span class="font-mono font-bold text-slate-900">Rp{{ number_format($todayRevenue ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-amber-700">
                        <span>Bayar Gaji Hari Ini (Mandiri):</span>
                        <span class="font-mono font-bold">Rp{{ number_format($todaySalaryExpense ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @if((($todayTopupBcaExpense ?? 0) + ($todayOtherExpense ?? 0)) > 0)
                    <div class="flex justify-between text-rose-600">
                        <span>Operasional &amp; Topup BCA Hari Ini (Mandiri):</span>
                        <span class="font-mono font-bold">Rp{{ number_format(($todayTopupBcaExpense ?? 0) + ($todayOtherExpense ?? 0), 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between pt-2 border-t border-slate-200/80 font-bold text-slate-800">
                        <span>Nett Hari Ini (di Mandiri):</span>
                        <span class="font-mono text-emerald-700">Rp{{ number_format(max(0, $todayNetRevenue ?? 0), 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Box B: Nett, Gross & Split Bulanan (Rekening Mandiri - Mulai Tgl 1) -->
                <div class="p-4 rounded-xl bg-emerald-50/40 border border-emerald-200/80 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between font-bold text-emerald-900 border-b border-emerald-200/60 pb-2">
                        <span>2. Nett, Gross &amp; Split Mandiri ({{ $periodLabel->translatedFormat('F Y') }})</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800">Mulai Tgl 1</span>
                    </div>

                    <div class="flex justify-between">
                        <span class="text-slate-600">Omset Kotor / Gross Mandiri ({{ $periodLabel->translatedFormat('M Y') }}):</span>
                        <span class="font-mono font-bold text-slate-900">Rp{{ number_format($splitBillMonth['total_omset'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Info Belanja Restock Bulan Ini (di BCA):</span>
                        <span class="font-mono font-semibold text-rose-600">Rp{{ number_format($splitBillMonth['restock_expense'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @if(($splitBillMonth['operational_expense'] ?? 0) > 0)
                    <div class="flex justify-between text-rose-600">
                        <span>Operasional &amp; Topup ke BCA (Mandiri):</span>
                        <span class="font-mono font-bold">Rp{{ number_format($splitBillMonth['operational_expense'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between text-amber-700">
                        <a href="{{ route('backoffice.employees.index', ['month' => $selectedMonth ?? date('Y-m')]) }}" class="hover:underline">Bayar Gaji Karyawan (Harian &times; Masuk, dari Mandiri) &rarr;:</a>
                        <span class="font-mono font-bold">Rp{{ number_format($splitBillMonth['employee_payroll'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-[11px] text-slate-500">
                        <span>Status Gaji: Dibayar Rp{{ number_format($monthPayrollPaid ?? 0, 0, ',', '.') }} &bull; Sisa Rp{{ number_format($monthPayrollUnpaid ?? 0, 0, ',', '.') }}</span>
                        <span class="text-sky-700 font-semibold">Saldo BCA: Rp{{ number_format(max(0, $bcaBalance), 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-emerald-200/70 font-bold text-slate-900">
                        <span>Nett Mandiri (Siap Split Pemilik):</span>
                        <span class="font-mono {{ $monthNettNum >= 0 ? 'text-emerald-700' : 'text-amber-700' }}">Rp{{ number_format(max(0, $monthNettNum), 0, ',', '.') }}</span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2">
                        <div class="p-2.5 rounded-xl bg-white border border-emerald-200">
                            <span class="text-[10px] text-slate-500 block font-semibold">50% Pengelola (dari Mandiri)</span>
                            <span class="font-mono font-bold text-sm text-emerald-700">Rp{{ number_format($splitBillMonth['share_pengelola'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-white border border-emerald-200">
                            <span class="text-[10px] text-slate-500 block font-semibold">50% Pemilik Usaha (dari Mandiri)</span>
                            <span class="font-mono font-bold text-sm text-emerald-700">Rp{{ number_format($splitBillMonth['share_investor'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Riwayat Modal & Topup Rekening BCA -->
            <div id="catatan-modal" class="pt-3 border-t border-slate-100 space-y-3 scroll-mt-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">Catatan Modal &amp; Topup Rekening BCA</h3>
                        <p class="text-[11px] text-slate-500">Semua suntik modal &amp; topup dari Mandiri ke BCA tercatat lintas tanggal (misal tgl 30 untuk belanja tgl 1).</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                        <span class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 font-semibold border border-sky-200">
                            Modal Awal: Rp{{ number_format($modalData['capital_only'] ?? 0, 0, ',', '.') }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-semibold border border-indigo-200">
                            Topup Mandiri &rarr; BCA: Rp{{ number_format($modalData['topup_from_mandiri'] ?? 0, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                @if(($modalData['history'] ?? collect())->isNotEmpty())
                <div class="overflow-x-auto border border-slate-200/70 rounded-xl">
                    <table class="w-full text-left text-xs min-w-[520px]">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 border-b border-slate-200/80">
                            <tr>
                                <th class="py-2 px-3">Tanggal</th>
                                <th class="py-2 px-3">Sumber / Jenis</th>
                                <th class="py-2 px-3">Keterangan</th>
                                <th class="py-2 px-3 text-right">Nominal</th>
                                <th class="py-2 px-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($modalData['history'] as $cap)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-2 px-3 font-mono text-slate-600 whitespace-nowrap">{{ $cap->transaction_date?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="py-2 px-3">
                                        @if($cap->category === 'TOPUP_BCA')
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Topup Mandiri &rarr; BCA</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Modal Awal BCA</span>
                                        @endif
                                    </td>
                                    <td class="py-2 px-3 text-slate-700">
                                        <span class="font-medium">{{ $cap->description }}</span>
                                        @if($cap->user)
                                            <span class="text-[10px] text-slate-400 block">Oleh: {{ $cap->user->name }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono font-bold text-sky-700 whitespace-nowrap">
                                        Rp{{ number_format($cap->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-2 px-2 text-right">
                                        <form method="POST" action="{{ route('backoffice.cashflow.destroy', $cap->id) }}" onsubmit="return confirm('Hapus catatan modal ini?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="redirect_to" value="dashboard">
                                            <button type="submit" class="text-[10px] text-slate-400 hover:text-rose-600 font-semibold px-1.5 py-0.5 rounded">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                    <div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-500">
                        Belum ada catatan modal awal. Klik <strong>+ Input Modal Awal</strong> untuk mencatat modal dan sumber dananya.
                    </div>
                @endif
            </div>
        </div>
        @endif

        <!-- 3B. Grafik Omset Harian & Persentase Pendapatan Bulan Ini -->
        @include('backoffice.partials.monthly-revenue-analytics', [
            'monthlyAnalytics' => $monthlyAnalytics ?? [],
            'canOwner' => $canOwner,
            'grossMarginPct' => $monthProfitMarginPct ?? null,
        ])

        <!-- 4. Primary Workspace Grid (12 Columns) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Left Column: Aktivitas Restock & Recent Orders Table (7 cols) -->
            <div class="lg:col-span-7 space-y-5">
                <!-- Aktivitas Pengeluaran Restock Terkini -->
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                    <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 font-mono uppercase tracking-wider">Restock</span>
                            <span class="text-xs text-slate-500">
                                Hari Ini: <strong class="text-rose-600 font-mono">Rp{{ number_format($todayRestockExpense ?? 0, 0, ',', '.') }}</strong>
                                &bull; Bulan Ini: <strong class="text-rose-600 font-mono">Rp{{ number_format($monthRestockExpense ?? 0, 0, ',', '.') }}</strong>
                            </span>
                        </div>
                        <a href="{{ route('backoffice.restock') }}" class="text-[11px] font-semibold text-emerald-700 hover:underline flex items-center gap-1">
                            <span>+ Catat Restock</span> &rarr;
                        </a>
                    </div>
                    <div class="pt-3">
                        @if(!empty($recentRestocks) && $recentRestocks->isNotEmpty())
                            <div class="divide-y divide-slate-100">
                                @foreach($recentRestocks as $restockItem)
                                    <div class="py-2 flex items-center justify-between text-xs gap-3">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-7 h-7 rounded-lg bg-rose-50 text-rose-700 flex items-center justify-center font-bold text-xs shrink-0">
                                                🧾
                                            </span>
                                            <div class="min-w-0">
                                                <span class="font-bold text-slate-800 block truncate">{{ $restockItem->description }}</span>
                                                <span class="text-[10px] text-slate-400 block">
                                                    {{ $restockItem->transaction_date?->format('d/m/Y') ?? '-' }}
                                                    @if($restockItem->receipt_image_path)
                                                        • <span class="text-emerald-700 font-semibold">Ada Bukti Foto</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <span class="font-bold text-rose-600 font-mono">Rp{{ number_format($restockItem->amount, 0, ',', '.') }}</span>
                                            <span class="text-[10px] text-slate-400 block">{{ $restockItem->user?->name ?? 'Admin' }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-4 text-slate-400 text-xs">
                                Belum ada catatan pengeluaran restock bulan ini.
                                <a href="{{ route('backoffice.restock') }}" class="text-emerald-600 font-semibold hover:underline block mt-1">Catat Restock &amp; Upload Bukti</a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Grafik Jam Sibuk Resto (Peak Hours Distribution) -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs">
                    <div class="flex items-center justify-between pb-2.5 border-b border-slate-100 mb-3">
                        <div>
                            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">Grafik Jam Sibuk Resto (Peak Hours)</h3>
                            <span class="text-[11px] text-slate-500">Distribusi omzet per jam operasional hari ini (08:00 - 22:00)</span>
                        </div>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">Real-Time</span>
                    </div>

                    @php
                        $maxHourlySales = !empty($hourlyDistribution) ? max($hourlyDistribution) : 1;
                        if ($maxHourlySales <= 0) $maxHourlySales = 1;
                    @endphp

                    <div class="flex items-end gap-1.5 h-32 pt-4 px-1 pb-1 border-b border-slate-200">
                        @foreach($hourlyDistribution as $hour => $sales)
                            @php
                                $barHeightPct = max(6, round(($sales / $maxHourlySales) * 100));
                                $isPeak = $sales > 0 && $sales >= ($maxHourlySales * 0.7);
                            @endphp
                            <div class="flex-1 flex flex-col items-center justify-end h-full group relative">
                                <div class="hidden group-hover:block absolute bottom-full mb-1 z-20 bg-slate-900 text-white text-[10px] py-1 px-1.5 rounded-lg whitespace-nowrap shadow-xs pointer-events-none font-mono">
                                    <span class="font-bold">{{ $hour }}</span>: Rp{{ number_format($sales, 0, ',', '.') }}
                                </div>
                                <div class="w-full rounded-t-lg transition-all duration-300 {{ $isPeak ? 'bg-amber-500' : ($sales > 0 ? 'bg-emerald-600' : 'bg-slate-200') }}"
                                     style="height: {{ $barHeightPct }}%"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex justify-between items-center text-[9px] text-slate-400 font-mono mt-1.5 px-0.5">
                        <span>08:00</span>
                        <span>12:00 (Makan Siang)</span>
                        <span>18:00 (Makan Malam)</span>
                        <span>22:00</span>
                    </div>
                </div>

                <!-- Recent Transactions Table -->
                <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-xs">
                    <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                        <div>
                            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">Transaksi Penjualan Terbaru</h3>
                            <span class="text-[11px] text-slate-500">Aktivitas real-time dari terminal kasir</span>
                        </div>
                        <a href="{{ route('backoffice.orders') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                            Lihat Semua &rarr;
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[560px] text-left text-xs">
                            <thead class="bg-slate-50 border-b border-slate-200/80 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="py-2.5 px-3">No. Struk</th>
                                    <th class="py-2.5 px-3">Item Pesanan</th>
                                    <th class="py-2.5 px-3">Waktu</th>
                                    <th class="py-2.5 px-3">Metode</th>
                                    <th class="py-2.5 px-3 text-right">Total Tagihan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($recentOrders as $order)
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <td class="py-2.5 px-3 font-mono tabular-nums font-bold text-slate-800">
                                            <div>{{ $order->order_number }}</div>
                                            <span class="text-[10px] text-slate-400 font-sans font-normal">{{ $order->user->name ?? 'Kasir' }}</span>
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-700 max-w-[180px]">
                                            <span class="font-semibold">{{ $order->items->count() }} item</span>
                                            <span class="text-[10px] text-slate-400 truncate block">
                                                {{ $order->items->pluck('product.name')->join(', ') }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-500 font-mono tabular-nums text-[11px]">
                                            {{ $order->created_at->format('H:i') }}
                                        </td>
                                        <td class="py-2.5 px-3">
                                            @php
                                                $method = $order->payments->first()->method ?? 'CASH';
                                            @endphp
                                            <span class="inline-block px-2 py-0.5 rounded-lg text-[10px] font-semibold {{ $method === 'CASH' ? 'bg-slate-100 text-slate-700' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                                {{ $method }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono tabular-nums font-bold text-emerald-700">
                                            Rp{{ number_format($order->final_amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-8 text-center text-xs text-slate-400">
                                            Belum ada transaksi hari ini. Buka kasir untuk memulai.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column: Top Selling Menu + Penggajian Bulanan (5 cols) -->
            <div class="lg:col-span-5 space-y-5">
                <!-- Top 5 Menu Terlaris -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">Menu Terlaris Hari Ini</h3>
                        <span class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Top 5</span>
                    </div>

                    @php
                        $maxQty = !empty($metrics['top_selling']) ? max(array_column($metrics['top_selling'], 'qty')) : 1;
                    @endphp

                    <div class="space-y-3">
                        @forelse ($metrics['top_selling'] as $idx => $prod)
                            @php
                                $percent = $maxQty > 0 ? round(($prod['qty'] / $maxQty) * 100) : 0;
                            @endphp
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-4 h-4 rounded-md bg-slate-100 text-slate-700 flex items-center justify-center text-[10px] font-bold font-mono shrink-0">
                                            {{ $idx + 1 }}
                                        </span>
                                        <span class="font-semibold text-slate-800 truncate">{{ $prod['name'] }}</span>
                                    </div>
                                    <div class="text-right shrink-0 font-mono tabular-nums">
                                        <span class="font-bold text-slate-800">Rp{{ number_format($prod['sales'], 0, ',', '.') }}</span>
                                        <span class="text-[10px] text-slate-400 ml-1">({{ $prod['qty'] }})</span>
                                    </div>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-1.5 rounded-full bg-emerald-500" style="width: {{ $percent }}%"></div>
                                </div>
                            </div>
                        @empty
                            <div class="py-6 text-center text-xs text-slate-400">
                                Belum ada menu terjual hari ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Akses Cepat Pengeluaran Restock & Bayar Gaji -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">Restock &amp; Bayar Gaji</h3>
                        <a href="{{ route('backoffice.employees.index') }}" class="text-[11px] font-semibold text-indigo-700 hover:underline">
                            Karyawan &rarr;
                        </a>
                    </div>

                    <div class="space-y-2.5 text-xs">
                        <a href="{{ route('backoffice.restock') }}" class="p-3 rounded-xl bg-rose-50/70 border border-rose-200/80 flex items-center justify-between hover:bg-rose-50 transition">
                            <div>
                                <span class="font-bold text-slate-800 block">Restock Hari Ini / Bulan Ini</span>
                                <span class="text-[11px] text-slate-500">Lihat nota &amp; bukti foto belanja</span>
                            </div>
                            <span class="font-mono font-bold text-rose-600">Rp{{ number_format($monthRestockExpense ?? 0, 0, ',', '.') }}</span>
                        </a>

                        @if($canOwner)
                        <a href="{{ route('backoffice.employees.index', ['month' => $selectedMonth ?? date('Y-m')]) }}" class="p-3 rounded-xl bg-amber-50/70 border border-amber-200/80 flex items-center justify-between hover:bg-amber-50 transition">
                            <div>
                                <span class="font-bold text-slate-800 block">Bayar Gaji Karyawan</span>
                                <span class="text-[11px] text-slate-500">Harian &times; masuk &bull; Sisa belum dibayar Rp{{ number_format($monthPayrollUnpaid ?? 0, 0, ',', '.') }}</span>
                            </div>
                            <span class="font-mono font-bold text-amber-700">Rp{{ number_format($monthEmployeePayroll ?? 0, 0, ',', '.') }}</span>
                        </a>
                        @else
                        <a href="{{ route('backoffice.employees.index') }}" class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200/80 flex items-center justify-between hover:bg-indigo-50 transition">
                            <div>
                                <span class="font-bold text-slate-800 block">Checklist Absensi Karyawan</span>
                                <span class="text-[11px] text-slate-500">Catat kehadiran staf hari ini</span>
                            </div>
                            <span class="text-[11px] font-bold text-indigo-700">Buka &rarr;</span>
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if($canOwner)
        <!-- MODAL: Input Modal Awal / Saldo Rekening & Cash Kasir -->
        <div x-show="modalAwalOpen"
             class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4 backdrop-blur-xs"
             x-cloak>
            <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-xl border border-slate-200"
                 @click.outside="modalAwalOpen = false">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
                        <h3 class="text-sm font-bold text-slate-900" x-text="modalTitle">Catat Modal Awal / Saldo Kas</h3>
                    </div>
                    <button type="button" @click="modalAwalOpen = false" class="text-slate-400 hover:text-slate-700 font-bold p-1">✕</button>
                </div>

                <form method="POST" action="{{ route('backoffice.cashflow.income') }}" class="space-y-3.5 text-xs">
                    @csrf
                    <input type="hidden" name="redirect_to" value="dashboard">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Jenis Pemasukan <span class="text-rose-500">*</span></label>
                            <select name="category" x-model="modalCategory" required class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 w-full text-xs font-medium">
                                <option value="CAPITAL_IN">Modal Awal / Suntik Modal</option>
                                <option value="SALES_CASH">Saldo Awal / Setoran Tunai</option>
                                <option value="OTHER_INCOME">Topup / Penyesuaian Saldo</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nominal (Rp) <span class="text-rose-500">*</span></label>
                            <input type="number"
                                   name="amount"
                                   min="1"
                                   step="1"
                                   placeholder="Contoh: 500000"
                                   required
                                   class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 w-full font-mono text-sm focus:ring-1 focus:ring-sky-500 focus:bg-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Masuk ke Rekening</label>
                            <select name="source_account" x-model="modalAccount" required class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 w-full text-xs font-medium">
                                <option value="BCA">Rekening BCA (Modal &amp; Belanja)</option>
                                <option value="MANDIRI">Rekening Mandiri (Omset &amp; Ops)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tanggal</label>
                            <input type="date"
                                   name="transaction_date"
                                   value="{{ date('Y-m-d') }}"
                                   required
                                   class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 w-full font-mono text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Keterangan</label>
                        <input type="text"
                               name="description"
                               x-model="modalDesc"
                               placeholder="Contoh: Suntik modal belanja untuk tgl 1"
                               required
                               class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 w-full text-xs">
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" @click="modalAwalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium text-xs transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs shadow-xs transition">
                            Simpan Catatan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: Topup Rekening BCA dari Rekening Mandiri -->
        <div x-show="topupBcaOpen"
             class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4 backdrop-blur-xs"
             x-cloak>
            <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-xl border border-slate-200"
                 @click.outside="topupBcaOpen = false">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                        <h3 class="text-sm font-bold text-slate-900">Topup Modal BCA dari Rekening Mandiri</h3>
                    </div>
                    <button type="button" @click="topupBcaOpen = false" class="text-slate-400 hover:text-slate-700 font-bold p-1">✕</button>
                </div>

                <form method="POST" action="{{ route('backoffice.cashflow.topup-bca') }}" class="space-y-3.5 text-xs">
                    @csrf
                    <input type="hidden" name="redirect_to" value="dashboard">

                    <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200 text-indigo-900 text-[11px] leading-relaxed">
                        Saldo <strong>Mandiri</strong> (Rp{{ number_format(max(0, $mandiriBalance), 0, ',', '.') }}) akan dipotong dan ditransfer masuk ke saldo modal <strong>BCA</strong> (saat ini Rp{{ number_format(max(0, $bcaBalance), 0, ',', '.') }}).
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nominal Topup ke BCA (Rp) <span class="text-rose-500">*</span></label>
                        <input type="number"
                               name="amount"
                               min="1"
                               step="1"
                               placeholder="Contoh: 1000000"
                               required
                               class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 w-full font-mono text-sm focus:ring-1 focus:ring-indigo-500 focus:bg-white">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tanggal Transfer</label>
                        <input type="date"
                               name="transaction_date"
                               value="{{ date('Y-m-d') }}"
                               required
                               class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 w-full font-mono text-xs">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Keterangan</label>
                        <input type="text"
                               name="description"
                               value="Topup modal belanja BCA dari omset Mandiri"
                               required
                               class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 w-full text-xs">
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" @click="topupBcaOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium text-xs transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition">
                            Transfer ke BCA
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
</x-app-layout>

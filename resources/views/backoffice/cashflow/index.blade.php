<x-app-layout>
    @section('page_title', 'Arus Kas & Buku Keuangan')

    <div x-data="{
        expenseModalOpen: false,
        incomeModalOpen: false,
        topupBcaOpen: false,
        receiptPreviewModal: false,
        previewImageUrl: '',
        incomeCategory: 'CAPITAL_IN',
        incomeAccount: 'BCA',
        incomeDesc: '',
        expenseCategory: 'RESTOCK_PURCHASE',
        expenseAccount: 'BCA',
        openIncomeModal(account = 'BCA', category = 'CAPITAL_IN', desc = '') {
            this.incomeAccount = account;
            this.incomeCategory = category;
            this.incomeDesc = desc;
            this.incomeModalOpen = true;
        },
        openReceiptPreview(url) {
            this.previewImageUrl = url;
            this.receiptPreviewModal = true;
        }
    }" class="space-y-6">

        <!-- Flash Status Notification -->
        @if (session('status'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs font-bold">✓</span>
                    <span>{{ session('status') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold p-1">✕</button>
            </div>
        @endif

        <!-- Top Header & Date Selector Strip -->
        <div class="bg-white rounded-2xl border border-stone-200/80 p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 font-mono">Manajemen Kas &amp; Likuiditas Toko</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-display font-bold text-[#5B0A14] tracking-tight">
                    Arus Kas &amp; Pembukuan Keuangan
                </h1>
                <p class="text-xs text-stone-500 mt-1">
                    Pantau Modal Awal, Omset Hari Ini, Restock Hari Ini, Bayar Gaji, serta Nett &amp; Gross secara langsung tanpa potongan omset H-1.
                </p>
            </div>

            <!-- Controls: Date Picker & Quick Actions -->
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('backoffice.cashflow.index') }}" class="flex items-center gap-1.5 bg-stone-50 p-1 rounded-xl border border-stone-200">
                    <label class="text-[11px] font-bold text-stone-600 pl-2">Tanggal:</label>
                    <input type="date"
                           name="date"
                           value="{{ request('date', $selectedDate) }}"
                           onchange="this.form.submit()"
                           class="bg-white border-0 rounded-lg text-xs font-mono py-1 px-2.5 text-stone-800 focus:ring-1 focus:ring-emerald-500 font-semibold">
                </form>

                <button type="button"
                        @click="openIncomeModal('BCA', 'CAPITAL_IN', 'Modal awal belanja di rekening BCA')"
                        class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs shadow-sm hover:shadow transition flex items-center gap-1.5 active:translate-y-px">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Modal BCA / Masuk</span>
                </button>

                <button type="button"
                        @click="topupBcaOpen = true"
                        class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-sm hover:shadow transition flex items-center gap-1.5 active:translate-y-px">
                    <span>Topup BCA</span>
                </button>

                <button type="button"
                        @click="expenseModalOpen = true"
                        class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm hover:shadow transition flex items-center gap-1.5 active:translate-y-px">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M20 12H4" />
                    </svg>
                    <span>Pengeluaran</span>
                </button>

                <a href="{{ route('backoffice.restock') }}"
                   class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-sm hover:shadow transition flex items-center gap-1.5 active:translate-y-px"
                   title="Catat belanja restock & unggah foto nota">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                    </svg>
                    <span>Restock &amp; Bukti</span>
                </a>

                <a href="{{ route('backoffice.cashflow.export-excel', request()->query()) }}"
                   class="px-3.5 py-2 rounded-xl bg-white hover:bg-stone-50 text-stone-700 font-bold text-xs border border-stone-200 shadow-sm transition flex items-center gap-1.5 active:translate-y-px"
                   title="Export Seluruh Laporan Arus Kas ke File Excel">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Export Excel</span>
                </a>
            </div>
        </div>

        @php
            $cfModal = $accountCapitalSummary['modal'] ?? ['total' => $metrics['month_modal_awal'] ?? 0, 'capital_only' => 0, 'topup_from_mandiri' => 0, 'today' => $metrics['today_modal_awal'] ?? 0];
            $cfBalances = $accountCapitalSummary['balances'] ?? ['bca' => 0, 'bca_modal_in' => 0, 'bca_topup_in' => 0, 'bca_outflow' => 0, 'mandiri' => 0, 'mandiri_pos_sales' => 0, 'mandiri_inflow_manual' => 0, 'mandiri_outflow' => 0, 'mandiri_topup_bca_out' => 0, 'total' => 0];
            $cfModalAllTime = (float) ($cfModal['total'] ?? 0);
            $cfBcaBalance = (float) ($cfBalances['bca'] ?? 0);
            $cfMandiriBalance = (float) ($cfBalances['mandiri'] ?? 0);
            $cfNettTodayNum = (float) ($metrics['nett_today'] ?? 0);
            $cfMonthNettNum = (float) ($metrics['month_nett'] ?? 0);
        @endphp

        <!-- SECTION 0: HERO HIGHLIGHT TOTAL SALDO (BCA + MANDIRI) -->
        <div class="rounded-2xl bg-gradient-to-br from-emerald-600 via-emerald-600 to-teal-700 p-4 sm:p-5 shadow-md text-white space-y-4">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                <!-- Left: Highlight Total Saldo -->
                <div class="lg:col-span-5 space-y-1.5">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/15 backdrop-blur-xs text-[10px] font-bold uppercase tracking-wider text-emerald-50">
                        <span class="w-2 h-2 rounded-full bg-emerald-200 animate-pulse"></span>
                        <span>Total Saldo (BCA + Mandiri)</span>
                    </div>
                    <div class="font-mono text-3xl sm:text-4xl font-extrabold tracking-tight text-white">
                        Rp {{ number_format(max(0, $cfBalances['total'] ?? 0), 0, ',', '.') }}
                    </div>
                    <p class="text-[11px] text-emerald-50/90 leading-relaxed">
                        Gabungan Saldo Rekening BCA + Rekening Mandiri (sejak 1 Des 2026).
                    </p>
                    <div class="pt-1 flex flex-wrap items-center gap-2">
                        <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-xl bg-white text-emerald-700 hover:bg-emerald-50 text-[11px] font-bold shadow-xs transition">
                            &larr; Dashboard Ringkas
                        </a>
                        <a href="#buku-mutasi" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-[11px] font-semibold transition">
                            Lihat Buku Mutasi &darr;
                        </a>
                    </div>
                </div>

                <!-- Right: 2 Rekening Utama -->
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-3 text-stone-800">
                    <div class="bg-white rounded-xl border {{ $cfBcaBalance <= 0 ? 'border-rose-300 ring-2 ring-rose-300/60' : 'border-white/80' }} p-3.5 shadow-sm flex flex-col justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700 block">Saldo Rekening BCA (Modal &amp; Belanja)</span>
                            <div class="mt-1 font-mono text-xl sm:text-2xl font-bold {{ $cfBcaBalance > 0 ? 'text-stone-900' : 'text-rose-600' }}">
                                Rp {{ number_format(max(0, $cfBcaBalance), 0, ',', '.') }}
                            </div>
                            <p class="text-[10px] text-stone-500 mt-0.5 leading-relaxed">
                                Modal Rp {{ number_format($cfBalances['bca_modal_in'] ?? 0, 0, ',', '.') }}
                                + Topup Rp {{ number_format($cfBalances['bca_topup_in'] ?? 0, 0, ',', '.') }}
                                &minus; Restock Rp {{ number_format($cfBalances['bca_outflow'] ?? 0, 0, ',', '.') }}
                                @if($cfBcaBalance <= 0)
                                    &bull; <strong class="text-rose-600">Kurang Rp {{ number_format(abs($cfBcaBalance), 0, ',', '.') }}</strong>
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 pt-1.5 border-t border-stone-100">
                            <button type="button"
                                    @click="openIncomeModal('BCA', 'CAPITAL_IN', 'Isi modal ke rekening BCA')"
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
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 block">Saldo Rekening Mandiri (Omset &amp; Split)</span>
                            <div class="mt-1 font-mono text-xl sm:text-2xl font-bold text-stone-900">
                                Rp {{ number_format(max(0, $cfMandiriBalance), 0, ',', '.') }}
                            </div>
                            <p class="text-[10px] text-stone-500 mt-0.5 leading-relaxed">
                                Omset Rp {{ number_format(($cfBalances['mandiri_pos_sales'] ?? 0) + ($cfBalances['mandiri_inflow_manual'] ?? 0), 0, ',', '.') }}
                                &minus; Gaji/Ops/Topup Rp {{ number_format($cfBalances['mandiri_outflow'] ?? 0, 0, ',', '.') }}
                                @if($cfMandiriBalance < 0)
                                    &bull; <strong class="text-amber-700">Kurang Rp {{ number_format(abs($cfMandiriBalance), 0, ',', '.') }}</strong>
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center justify-between pt-1.5 border-t border-stone-100 text-[11px]">
                            <span class="text-stone-500">Topup BCA: <strong class="font-mono text-stone-700">Rp {{ number_format($cfBalances['mandiri_topup_bca_out'] ?? 0, 0, ',', '.') }}</strong></span>
                            <button type="button"
                                    @click="openIncomeModal('MANDIRI', 'OTHER_INCOME', 'Saldo awal / tambah rekening Mandiri')"
                                    class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-bold transition">
                                + Isi Mandiri
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- EASY NAVIGATION BAR -->
        <div class="bg-white rounded-2xl border border-stone-200/80 px-3 py-2.5 shadow-sm flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 px-1.5">Navigasi Cepat:</span>
                <a href="#pilar-harian" class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold text-[11px] transition">1. Omset, Restock, Gaji &amp; Nett</a>
                <a href="#rekap-nett" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-[11px] transition">2. Alokasi &amp; Rekap MTD</a>
                <a href="#grafik-bulanan" class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold text-[11px] transition">3. Grafik &amp; % Bulan Ini</a>
                <a href="#buku-mutasi" class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 font-semibold text-[11px] transition">4. Buku Mutasi</a>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('backoffice.restock') }}" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-[11px] transition">+ Catat Restock</a>
                <a href="{{ route('backoffice.employees.index') }}" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-semibold text-[11px] transition">Gaji Staf</a>
            </div>
        </div>

        <!-- SECTION 1: 4 PILAR OPERASIONAL HARIAN & BULANAN -->
        <div id="pilar-harian" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5 scroll-mt-4">
            <!-- 1. Omset Hari Ini (Mandiri) -->
            <div class="bg-white rounded-2xl border border-emerald-200/80 p-4 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Omset Hari Ini</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700">Mandiri</span>
                    </div>
                    <div class="font-mono text-2xl font-bold text-stone-900">
                        Rp {{ number_format($metrics['omzet_hari_ini'] ?? 0, 0, ',', '.') }}
                    </div>
                    <p class="text-[11px] text-stone-500 mt-1">
                        Tunai Rp {{ number_format($metrics['omzet_hari_ini_cash'] ?? 0, 0, ',', '.') }} &bull; QRIS Rp {{ number_format($metrics['omzet_hari_ini_non_cash'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <div class="mt-3 pt-2.5 border-t border-stone-100 flex items-center justify-between text-[11px]">
                    <span class="text-stone-500">Gross Bulan Ini:</span>
                    <span class="font-mono font-bold text-emerald-700">Rp {{ number_format($metrics['month_revenue'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 3. Restock Hari Ini (BCA) -->
            <div class="bg-white rounded-2xl border border-rose-200/80 p-4 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Restock Hari Ini</span>
                        <a href="{{ route('backoffice.restock') }}" class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 transition">BCA</a>
                    </div>
                    <div class="font-mono text-2xl font-bold text-rose-600">
                        Rp {{ number_format($metrics['today_restock'] ?? 0, 0, ',', '.') }}
                    </div>
                    <p class="text-[11px] text-stone-500 mt-1">Belanja bahan dari rekening BCA</p>
                </div>
                <div class="mt-3 pt-2.5 border-t border-stone-100 flex items-center justify-between text-[11px]">
                    <span class="text-stone-500">Restock Bulan Ini:</span>
                    <span class="font-mono font-bold text-rose-600">Rp {{ number_format($metrics['month_restock'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 4. Bayar Gaji (Mandiri) -->
            <div class="bg-white rounded-2xl border border-amber-200/80 p-4 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Bayar Gaji</span>
                        <a href="{{ route('backoffice.employees.index') }}" class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 transition">Mandiri</a>
                    </div>
                    <div class="font-mono text-2xl font-bold text-amber-700">
                        Rp {{ number_format($metrics['today_salary'] ?? 0, 0, ',', '.') }}
                    </div>
                    <p class="text-[11px] text-stone-500 mt-1">Pembayaran gaji dari Mandiri</p>
                </div>
                <div class="mt-3 pt-2.5 border-t border-stone-100 flex items-center justify-between text-[11px]">
                    <span class="text-stone-500">Bayar Gaji Bulan Ini:</span>
                    <span class="font-mono font-bold text-amber-700">Rp {{ number_format($metrics['month_salary'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 5. Nett & Gross (Mandiri) -->
            <div class="bg-emerald-50/70 rounded-2xl border border-emerald-300/80 p-4 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Nett &amp; Gross</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-white text-emerald-700 border border-emerald-200">Mandiri</span>
                    </div>
                    <div class="font-mono text-2xl font-bold {{ $cfNettTodayNum >= 0 ? 'text-emerald-800' : 'text-amber-700' }}">
                        Rp {{ number_format(max(0, $cfNettTodayNum), 0, ',', '.') }}
                    </div>
                    <p class="text-[11px] text-emerald-900/75 mt-1">
                        Nett Mandiri Hari Ini (Gross Rp {{ number_format($metrics['gross_today'] ?? 0, 0, ',', '.') }})
                    </p>
                </div>
                <div class="mt-3 pt-2.5 border-t border-emerald-200/70 flex items-center justify-between text-[11px]">
                    <span class="text-emerald-900/70 font-medium">Nett Bulan Ini:</span>
                    <span class="font-mono font-bold text-emerald-800">Rp {{ number_format(max(0, $cfMonthNettNum), 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- SECTION 2: DISTRIBUSI DANA HARI INI & REKAP BULANAN -->
        <div id="rekap-nett" class="grid grid-cols-1 lg:grid-cols-12 gap-5 scroll-mt-4">
            <!-- Left: SVG Donut Chart Distribusi Pengeluaran & Sisa Kas -->
            <div class="lg:col-span-5 bg-white rounded-2xl border border-stone-200/80 p-5 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wide text-stone-800">Alokasi Kas Hari Ini</h3>
                        <p class="text-[11px] text-stone-500">Proporsi Restock, Gaji, &amp; Operasional terhadap Modal + Omset</p>
                    </div>
                    <span class="font-mono text-[11px] font-bold text-stone-600 bg-stone-100 px-2.5 py-1 rounded-lg">
                        {{ $metrics['today_date'] }}
                    </span>
                </div>

                @php
                    $pie = $metrics['pie_chart'];
                    $circumference = $pie['circumference'] ?? 314.16;
                @endphp

                <div class="flex flex-col sm:flex-row items-center gap-6 py-2">
                    <div class="relative w-36 h-36 shrink-0">
                        <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90">
                            <circle cx="60" cy="60" r="50" fill="none" stroke="#F5F5F4" stroke-width="14" />
                            @if(($pie['restock']['stroke_length'] ?? 0) > 0)
                                <circle cx="60" cy="60" r="50" fill="none"
                                        stroke="{{ $pie['restock']['color'] }}"
                                        stroke-width="14"
                                        stroke-dasharray="{{ $pie['restock']['stroke_length'] }} {{ $circumference }}"
                                        stroke-dashoffset="{{ $pie['restock']['stroke_offset'] }}" />
                            @endif
                            @if(($pie['salary']['stroke_length'] ?? 0) > 0)
                                <circle cx="60" cy="60" r="50" fill="none"
                                        stroke="{{ $pie['salary']['color'] }}"
                                        stroke-width="14"
                                        stroke-dasharray="{{ $pie['salary']['stroke_length'] }} {{ $circumference }}"
                                        stroke-dashoffset="{{ $pie['salary']['stroke_offset'] }}" />
                            @endif
                            @if(($pie['operational']['stroke_length'] ?? 0) > 0)
                                <circle cx="60" cy="60" r="50" fill="none"
                                        stroke="{{ $pie['operational']['color'] }}"
                                        stroke-width="14"
                                        stroke-dasharray="{{ $pie['operational']['stroke_length'] }} {{ $circumference }}"
                                        stroke-dashoffset="{{ $pie['operational']['stroke_offset'] }}" />
                            @endif
                            @if(($pie['retained']['stroke_length'] ?? 0) > 0)
                                <circle cx="60" cy="60" r="50" fill="none"
                                        stroke="{{ $pie['retained']['color'] }}"
                                        stroke-width="14"
                                        stroke-dasharray="{{ $pie['retained']['stroke_length'] }} {{ $circumference }}"
                                        stroke-dashoffset="{{ $pie['retained']['stroke_offset'] }}" />
                            @endif
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-2">
                            <span class="text-[9px] font-bold uppercase text-stone-400">Rasio Keluar</span>
                            <span class="font-mono text-base font-bold text-stone-800">{{ $metrics['rasio_belanja_hari_ini'] ?? 0 }}%</span>
                        </div>
                    </div>

                    <div class="flex-1 w-full space-y-2.5 text-xs">
                        @foreach(['restock', 'salary', 'operational', 'retained'] as $sliceKey)
                            @php $slice = $pie[$sliceKey]; @endphp
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $slice['color'] }}"></span>
                                    <span class="text-stone-700 font-medium truncate">{{ $slice['label'] }}</span>
                                </div>
                                <div class="text-right font-mono shrink-0">
                                    <span class="font-bold text-stone-900">Rp {{ number_format($slice['amount'], 0, ',', '.') }}</span>
                                    <span class="text-[10px] text-stone-400 ml-1">({{ $slice['percentage'] }}%)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Right: Ringkasan Perhitungan Kas Hari Ini vs Bulanan -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-stone-200/80 p-5 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Harian -->
                <div class="p-4 rounded-xl bg-stone-50/80 border border-stone-200/80 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-stone-200/70">
                        <span class="font-bold text-stone-900">Ringkasan BCA &amp; Mandiri Hari Ini</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-sky-100 text-sky-800">Harian</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-stone-600">Sisa Saldo Modal BCA</span>
                        <span class="font-mono font-bold text-sky-700">Rp {{ number_format(max(0, $cfBcaBalance), 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-rose-600">
                        <span>Belanja Restock Hari Ini (BCA)</span>
                        <span class="font-mono font-bold">Rp {{ number_format($metrics['today_restock'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pt-1 border-t border-stone-200/60">
                        <span class="text-stone-600">Omset Hari Ini / Gross (Mandiri)</span>
                        <span class="font-mono font-bold text-emerald-700">Rp {{ number_format($metrics['omzet_hari_ini'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-amber-700">
                        <span>Bayar Gaji Hari Ini (Mandiri)</span>
                        <span class="font-mono font-bold">Rp {{ number_format($metrics['today_salary'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @if((($metrics['today_operational'] ?? 0) + ($metrics['today_other_expense'] ?? 0)) > 0)
                    <div class="flex justify-between text-rose-600">
                        <span>Operasional &amp; Topup BCA (Mandiri)</span>
                        <span class="font-mono font-bold">Rp {{ number_format(($metrics['today_operational'] ?? 0) + ($metrics['today_other_expense'] ?? 0), 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="pt-2 border-t border-stone-200 flex justify-between font-bold text-stone-900">
                        <span>Nett Mandiri Hari Ini</span>
                        <span class="font-mono text-emerald-700">
                            Rp {{ number_format(max(0, $cfNettTodayNum), 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                <!-- Bulanan (MTD) -->
                <div class="p-4 rounded-xl bg-emerald-50/50 border border-emerald-200/80 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-emerald-200/70">
                        <span class="font-bold text-emerald-950">Nett &amp; Gross Mandiri (MTD)</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800">Mulai Tgl 1</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-stone-600">Total Omset Kotor / Gross (Mandiri)</span>
                        <span class="font-mono font-bold text-stone-900">Rp {{ number_format($metrics['month_revenue'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Info Restock Bulan Ini (di BCA)</span>
                        <span class="font-mono font-semibold text-rose-600">Rp {{ number_format($metrics['month_restock'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-amber-700">
                        <span>Total Bayar Gaji (Mandiri)</span>
                        <span class="font-mono font-bold">Rp {{ number_format($metrics['month_salary'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @if(($metrics['month_operational_other'] ?? 0) > 0)
                    <div class="flex justify-between text-rose-600">
                        <span>Operasional &amp; Topup BCA (Mandiri)</span>
                        <span class="font-mono font-bold">Rp {{ number_format($metrics['month_operational_other'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="pt-2 border-t border-emerald-200 flex justify-between font-bold text-emerald-950">
                        <span>Nett Mandiri (Gross &minus; Gaji &amp; Ops):</span>
                        <span class="font-mono text-emerald-700">
                            Rp {{ number_format(max(0, $cfMonthNettNum), 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="flex justify-between text-[11px] font-semibold text-sky-700">
                        <span>Saldo Rekening BCA Tersedia:</span>
                        <span class="font-mono">Rp {{ number_format(max(0, $cfBcaBalance), 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 2B: GRAFIK & PERSENTASE PENDAPATAN BULAN INI -->
        @include('backoffice.partials.monthly-revenue-analytics', [
            'monthlyAnalytics' => $monthlyAnalytics ?? [],
            'canOwner' => true,
        ])

        <!-- SECTION 3: BUKU KAS & RIWAYAT MUTASI KEUANGAN -->
        <div id="buku-mutasi" class="bg-white rounded-2xl border border-stone-200/80 p-5 shadow-sm space-y-4 scroll-mt-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-display font-bold text-stone-900">
                        Buku Kas &amp; Riwayat Mutasi Keuangan
                    </h3>
                    <p class="text-xs text-stone-500 mt-0.5">Catatan Modal Awal, pemasukan lain, belanja bahan baku restock, bayar gaji, dan biaya operasional.</p>
                </div>

                <!-- Filter Form -->
                <form method="GET" action="{{ route('backoffice.cashflow.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                    <input type="month"
                           name="filter_month"
                           value="{{ ($selectedMonth ?? date('Y-m')) === 'all' ? '' : ($selectedMonth ?? date('Y-m')) }}"
                           onchange="this.form.submit()"
                           class="bg-stone-50 border border-stone-200 rounded-xl py-1.5 px-2.5 text-xs font-mono font-semibold focus:ring-1 focus:ring-emerald-500"
                           title="Filter periode bulan (mulai tanggal 1)">

                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari keterangan / no ref..."
                           class="bg-stone-50 border border-stone-200 rounded-xl py-1.5 px-3 text-xs w-44 focus:ring-1 focus:ring-emerald-500">

                    <select name="type" onchange="this.form.submit()" class="bg-stone-50 border border-stone-200 rounded-xl py-1.5 px-2.5 text-xs font-medium focus:ring-1 focus:ring-emerald-500">
                        <option value="">Semua Tipe</option>
                        <option value="INFLOW" {{ request('type') === 'INFLOW' ? 'selected' : '' }}>Uang Masuk (In)</option>
                        <option value="OUTFLOW" {{ request('type') === 'OUTFLOW' ? 'selected' : '' }}>Pengeluaran (Out)</option>
                    </select>

                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-stone-800 hover:bg-stone-900 text-white font-bold text-xs transition">
                        Filter
                    </button>
                    @if(request('search') || request('type') || request('category'))
                        <a href="{{ route('backoffice.cashflow.index') }}" class="text-rose-600 text-xs font-bold hover:underline px-1">Reset</a>
                    @endif
                </form>
            </div>

            <!-- Ledger Summary Strip: IN, OUT, SISA MUTASI -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 my-4 p-3 rounded-xl bg-stone-50 border border-stone-200/60">
                <div class="flex items-center justify-between sm:justify-start sm:gap-3">
                    <span class="text-xs text-stone-500 font-medium">Total Masuk Terdaftar:</span>
                    <span class="font-mono font-bold text-emerald-700 text-xs">+Rp {{ number_format($ledgerSummary['total_inflow'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between sm:justify-start sm:gap-3">
                    <span class="text-xs text-stone-500 font-medium">Total Keluar Terdaftar:</span>
                    <span class="font-mono font-bold text-rose-700 text-xs">-Rp {{ number_format($ledgerSummary['total_outflow'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between sm:justify-start sm:gap-3">
                    <span class="text-xs text-stone-500 font-medium">Selisih Mutasi (Net In - Out):</span>
                    <span class="font-mono font-bold text-xs {{ ($ledgerSummary['net_balance'] ?? 0) >= 0 ? 'text-indigo-900' : 'text-rose-600' }}">
                        Rp {{ number_format($ledgerSummary['net_balance'] ?? 0, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <!-- Table in Pastel Soft Design -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs min-w-[660px]">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/70 text-stone-600 font-semibold text-[11px]">
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-2 text-center">Tipe</th>
                            <th class="py-2.5 px-3">Kategori</th>
                            <th class="py-2.5 px-3">Keterangan</th>
                            <th class="py-2.5 px-2 text-center">Bukti Struk</th>
                            <th class="py-2.5 px-3">Akun Kas</th>
                            <th class="py-2.5 px-3 text-right">Nominal</th>
                            <th class="py-2.5 px-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse($mutations as $m)
                            <tr class="hover:bg-stone-50/60 transition">
                                <td class="py-3 px-3 font-mono text-stone-600 whitespace-nowrap">
                                    {{ $m->transaction_date->format('d/m/Y') }}
                                </td>

                                <td class="py-3 px-2 text-center">
                                    @if($m->type === 'INFLOW')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100/70 text-emerald-800 border border-emerald-200/70">
                                            MASUK
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100/70 text-rose-800 border border-rose-200/70">
                                            KELUAR
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3 px-3 font-bold text-[11px] text-stone-800">
                                    @switch($m->category)
                                        @case('RESTOCK_PURCHASE') Belanja Bahan (BCA) @break
                                        @case('OPERATIONAL') Biaya Operasional (Mandiri) @break
                                        @case('PETTY_CASH') Kas Kecil @break
                                        @case('SALARY') Bayar Gaji Staf (Mandiri) @break
                                        @case('TOPUP_BCA') Topup Mandiri &rarr; BCA @break
                                        @case('CAPITAL_IN')
                                        @case('CAPITAL_INJECTION') Modal Awal (BCA) @break
                                        @case('SALES_CASH') Penjualan Tunai (Mandiri) @break
                                        @case('SALES_NON_CASH') Penjualan QRIS (Mandiri) @break
                                        @case('OWNER_WITHDRAWAL') Penarikan Split (Mandiri) @break
                                        @default {{ $m->category }}
                                    @endswitch
                                </td>

                                <td class="py-3 px-3 text-stone-800">
                                    <span class="font-medium">{{ $m->description }}</span>
                                    @if($m->user)
                                        <span class="text-[10px] text-stone-400 block">Oleh: {{ $m->user->name }}</span>
                                    @endif
                                </td>

                                <td class="py-3 px-2 text-center">
                                    @if($m->receipt_image_path)
                                        <button type="button"
                                                @click="openReceiptPreview('{{ asset($m->receipt_image_path) }}')"
                                                class="px-2 py-0.5 rounded-lg border border-stone-200 bg-white text-[10px] font-semibold text-stone-700 hover:bg-stone-50 transition shadow-xs"
                                                title="Lihat Foto Struk">
                                            📷 Struk
                                        </button>
                                    @else
                                        <span class="text-[10px] text-stone-300">-</span>
                                    @endif
                                </td>

                                <td class="py-3 px-3 text-[11px] text-stone-600">
                                    @php $effAcc = \App\Services\Finance\CashflowService::resolveEffectiveAccount($m->source_account, $m->category); @endphp
                                    @if($effAcc === 'BCA')
                                        <span class="px-2 py-0.5 rounded-lg bg-sky-50 text-sky-800 border border-sky-200 font-semibold text-[10px]">BCA (Modal)</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold text-[10px]">Mandiri (Omset)</span>
                                    @endif
                                </td>

                                <td class="py-3 px-3 text-right font-mono font-bold text-sm whitespace-nowrap {{ $m->type === 'INFLOW' ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $m->type === 'INFLOW' ? '+' : '-' }}Rp {{ number_format($m->amount, 0, ',', '.') }}
                                </td>

                                <td class="py-3 px-2 text-right">
                                    <form method="POST"
                                          action="{{ route('backoffice.cashflow.destroy', $m->id) }}"
                                          onsubmit="return confirm('Hapus catatan arus kas ini?')"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1 rounded-md text-stone-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Hapus Mutasi">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-xs text-stone-400">
                                    Belum ada catatan mutasi kas pada periode ini. Klik "+ Modal Awal / Masuk" atau "- Pengeluaran" untuk menambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($mutations->hasPages())
                <div class="pt-4 border-t border-stone-100">
                    {{ $mutations->links() }}
                </div>
            @endif
        </div>

        <!-- MODAL: Catat Pengeluaran Baru -->
        <div x-show="expenseModalOpen"
             class="fixed inset-0 bg-stone-900/50 z-50 flex items-center justify-center p-3 sm:p-4 backdrop-blur-xs overflow-y-auto"
             x-cloak>
            <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-xl border border-stone-200 max-h-[90vh] overflow-y-auto animate-in fade-in duration-150"
                 @click.outside="expenseModalOpen = false">
                <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                        <h3 class="text-sm font-display font-bold text-stone-900 tracking-tight">
                            Catat Pengeluaran Kas (Outflow)
                        </h3>
                    </div>
                    <button type="button" @click="expenseModalOpen = false" class="text-stone-400 hover:text-stone-700 font-bold p-1">✕</button>
                </div>

                <form method="POST" action="{{ route('backoffice.cashflow.expense') }}" enctype="multipart/form-data" class="space-y-3.5 text-xs">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-stone-700 mb-1">Kategori Pengeluaran <span class="text-rose-500">*</span></label>
                            <select name="category" required class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full text-xs font-medium focus:ring-1 focus:ring-rose-500 focus:bg-white">
                                <option value="RESTOCK_PURCHASE">Belanja Bahan Baku (Restock)</option>
                                <option value="OPERATIONAL">Biaya Operasional Toko</option>
                                <option value="PETTY_CASH">Kas Kecil Harian</option>
                                <option value="SALARY">Bayar Gaji / Upah Karyawan</option>
                                <option value="RENT_UTILITIES">Listrik / Air / Sewa</option>
                                <option value="OWNER_WITHDRAWAL">Prive / Tarik Kas Owner</option>
                                <option value="OTHER">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-stone-700 mb-1">Nominal (Rp) <span class="text-rose-500">*</span></label>
                            <input type="number"
                                   name="amount"
                                   min="1"
                                   step="1"
                                   placeholder="Contoh: 75000"
                                   required
                                   class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full font-mono text-sm focus:ring-1 focus:ring-rose-500 focus:bg-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-stone-700 mb-1">Dari Rekening <span class="text-rose-500">*</span></label>
                            <select name="source_account" x-model="expenseAccount" required class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full text-xs font-medium focus:ring-1 focus:ring-rose-500 focus:bg-white">
                                <option value="BCA">Rekening BCA (Modal &amp; Belanja)</option>
                                <option value="MANDIRI">Rekening Mandiri (Omset, Gaji &amp; Ops)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-stone-700 mb-1">Tanggal Transaksi <span class="text-rose-500">*</span></label>
                            <input type="date"
                                   name="transaction_date"
                                   value="{{ date('Y-m-d') }}"
                                   required
                                   class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full font-mono text-xs focus:ring-1 focus:ring-rose-500 focus:bg-white">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Keterangan Pengeluaran <span class="text-rose-500">*</span></label>
                        <input type="text"
                               name="description"
                               placeholder="Contoh: Beli bumbu pelengkap dan minyak goreng di pasar"
                               required
                               class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full text-xs focus:ring-1 focus:ring-rose-500 focus:bg-white">
                    </div>

                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Upload Foto Nota / Struk (Opsional)</label>
                        <input type="file"
                               name="receipt_image"
                               accept="image/*"
                               class="w-full text-xs text-stone-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-stone-100 file:text-stone-700 hover:file:bg-stone-200 cursor-pointer">
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-stone-100">
                        <button type="button" @click="expenseModalOpen = false" class="px-4 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-medium text-xs transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition">
                            Simpan Pengeluaran
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: Catat Modal Awal / Pemasukan Kas Baru -->
        <div x-show="incomeModalOpen"
             class="fixed inset-0 bg-stone-900/50 z-50 flex items-center justify-center p-3 sm:p-4 backdrop-blur-xs overflow-y-auto"
             x-cloak>
            <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-xl border border-stone-200 max-h-[90vh] overflow-y-auto animate-in fade-in duration-150"
                 @click.outside="incomeModalOpen = false">
                <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
                        <h3 class="text-sm font-display font-bold text-stone-900 tracking-tight">
                            Catat Modal Awal / Pemasukan Kas
                        </h3>
                    </div>
                    <button type="button" @click="incomeModalOpen = false" class="text-stone-400 hover:text-stone-700 font-bold p-1">✕</button>
                </div>

                <form method="POST" action="{{ route('backoffice.cashflow.income') }}" class="space-y-3.5 text-xs">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-stone-700 mb-1">Kategori Pemasukan <span class="text-emerald-500">*</span></label>
                            <select name="category" x-model="incomeCategory" required class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full text-xs font-medium focus:ring-1 focus:ring-emerald-500 focus:bg-white">
                                <option value="CAPITAL_IN">Modal Awal / Suntik Modal</option>
                                <option value="SALES_CASH">Saldo Awal / Setoran Tunai</option>
                                <option value="OTHER_INCOME">Topup / Saldo Rekening / Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-stone-700 mb-1">Nominal (Rp) <span class="text-emerald-500">*</span></label>
                            <input type="number"
                                   name="amount"
                                   min="1"
                                   step="1"
                                   placeholder="Contoh: 500000"
                                   required
                                   class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full font-mono text-sm focus:ring-1 focus:ring-emerald-500 focus:bg-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-stone-700 mb-1">Masuk ke Rekening <span class="text-emerald-500">*</span></label>
                            <select name="source_account" x-model="incomeAccount" required class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full text-xs font-medium focus:ring-1 focus:ring-emerald-500 focus:bg-white">
                                <option value="BCA">Rekening BCA (Modal &amp; Belanja)</option>
                                <option value="MANDIRI">Rekening Mandiri (Omset &amp; Ops)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-stone-700 mb-1">Tanggal Transaksi <span class="text-emerald-500">*</span></label>
                            <input type="date"
                                   name="transaction_date"
                                   value="{{ date('Y-m-d') }}"
                                   required
                                   class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full font-mono text-xs focus:ring-1 focus:ring-emerald-500 focus:bg-white">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Keterangan <span class="text-emerald-500">*</span></label>
                        <input type="text"
                               name="description"
                               x-model="incomeDesc"
                               placeholder="Contoh: Suntik modal belanja untuk tgl 1"
                               required
                               class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full text-xs focus:ring-1 focus:ring-emerald-500 focus:bg-white">
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-stone-100">
                        <button type="button" @click="incomeModalOpen = false" class="px-4 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-medium text-xs transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs shadow-sm transition">
                            Simpan Pemasukan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: Topup Rekening BCA dari Rekening Mandiri -->
        <div x-show="topupBcaOpen"
             class="fixed inset-0 bg-stone-900/50 z-50 flex items-center justify-center p-3 sm:p-4 backdrop-blur-xs overflow-y-auto"
             x-cloak>
            <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-xl border border-stone-200 animate-in fade-in duration-150"
                 @click.outside="topupBcaOpen = false">
                <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                        <h3 class="text-sm font-display font-bold text-stone-900">Topup Modal BCA dari Mandiri</h3>
                    </div>
                    <button type="button" @click="topupBcaOpen = false" class="text-stone-400 hover:text-stone-700 font-bold p-1">✕</button>
                </div>

                <form method="POST" action="{{ route('backoffice.cashflow.topup-bca') }}" class="space-y-3.5 text-xs">
                    @csrf
                    <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200 text-indigo-900 text-[11px] leading-relaxed">
                        Saldo <strong>Mandiri</strong> (Rp {{ number_format(max(0, $cfMandiriBalance), 0, ',', '.') }}) ditransfer masuk ke modal <strong>BCA</strong> (saat ini Rp {{ number_format(max(0, $cfBcaBalance), 0, ',', '.') }}).
                    </div>

                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Nominal Topup ke BCA (Rp) <span class="text-rose-500">*</span></label>
                        <input type="number" name="amount" min="1" step="1" placeholder="Contoh: 1000000" required
                               class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full font-mono text-sm focus:ring-1 focus:ring-indigo-500 focus:bg-white">
                    </div>

                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Tanggal Transfer</label>
                        <input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required
                               class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full font-mono text-xs">
                    </div>

                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Keterangan</label>
                        <input type="text" name="description" value="Topup modal belanja BCA dari omset Mandiri" required
                               class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-full text-xs">
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-stone-100">
                        <button type="button" @click="topupBcaOpen = false" class="px-4 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-medium text-xs transition">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-sm transition">Transfer ke BCA</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: Preview Foto Struk Transaksi -->
        <div x-show="receiptPreviewModal"
             class="fixed inset-0 bg-stone-900/60 z-50 flex items-center justify-center p-4 backdrop-blur-xs"
             x-cloak>
            <div class="bg-white rounded-2xl max-w-xl w-full p-5 shadow-2xl border border-stone-200 animate-in fade-in duration-150"
                 @click.outside="receiptPreviewModal = false">
                <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-3">
                    <span class="text-xs font-bold uppercase font-mono text-stone-700">Bukti Foto Struk Belanja</span>
                    <button type="button" @click="receiptPreviewModal = false" class="text-stone-400 hover:text-stone-700 font-bold p-1">✕</button>
                </div>
                <div class="max-h-[75vh] overflow-auto flex items-center justify-center bg-stone-50 rounded-xl p-2 border border-stone-200">
                    <img :src="previewImageUrl" alt="Foto Struk" class="max-h-[70vh] object-contain rounded-lg">
                </div>
            </div>
        </div>

    </div>
</x-app-layout>

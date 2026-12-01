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
        modalCategory: 'CAPITAL_IN',
        modalAccount: 'CASH_DRAWER',
        modalTitle: 'Catat Modal Awal / Suntik Dana',
        modalDesc: 'Modal awal kas / suntik modal',
        openCapitalModal(account = 'CASH_DRAWER', category = 'CAPITAL_IN', title = 'Catat Modal Awal / Suntik Dana', desc = 'Modal awal kas / suntik modal') {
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
                    Pantau Modal Keseluruhan, Saldo Rekening &amp; Cash Kasir, Omset Hari Ini, Restock, Bayar Gaji, serta Nett &amp; Gross.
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
                        @click="openCapitalModal('CASH_DRAWER', 'CAPITAL_IN', 'Catat Modal Awal / Suntik Dana', 'Modal awal belanja & operasional')"
                        class="px-3 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-semibold text-xs transition flex items-center gap-1.5 shadow-xs">
                    <span>+ Modal Awal</span>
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

        <!-- 2. Saldo Keseluruhan (Rekening Bank vs Cash di Kasir) & 5 Pilar Keuangan -->
        @php
            $canOwner = auth()->user()?->canViewOwnerSplit();
            $periodLabel = $periodDisplay ?? $periodStart;
            $modalData = $accountCapitalSummary['modal'] ?? ['total' => $monthModalAwal ?? 0, 'today' => $todayModalAwal ?? 0, 'cash_drawer' => 0, 'bank_account' => 0, 'petty_cash' => 0, 'history' => collect()];
            $balanceData = $accountCapitalSummary['balances'] ?? ['bank_account' => 0, 'bank_inflow_manual' => 0, 'bank_pos_sales' => 0, 'bank_outflow' => 0, 'cash_kasir' => 0, 'cash_drawer' => 0, 'petty_cash' => 0, 'cash_inflow_manual' => 0, 'cash_pos_sales' => 0, 'cash_outflow' => 0, 'total' => 0];
            $modalTotalAllTime = (float) ($modalData['total'] ?? 0);
            $monthNettNum = (float) ($monthNetRevenue ?? 0);
            $monthNettWithModal = $modalTotalAllTime + $monthNettNum;
            $todayNettWithModal = $modalTotalAllTime + (float) ($todayNetRevenue ?? 0);
        @endphp

        @if($canOwner)
        <!-- Saldo Keseluruhan per Akun (Rekening Bank & Cash di Kasir) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
            <div class="bg-white rounded-2xl border border-indigo-200/80 p-4 shadow-xs flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-700 block">Saldo Rekening Bank</span>
                    <div class="mt-1 font-mono tabular-nums text-lg sm:text-xl font-bold {{ ($balanceData['bank_account'] ?? 0) >= 0 ? 'text-slate-900' : 'text-amber-700' }}">
                        Rp{{ number_format(max(0, $balanceData['bank_account'] ?? 0), 0, ',', '.') }}
                    </div>
                    <span class="text-[10px] text-slate-500 block mt-0.5 leading-relaxed">
                        Masuk Rp{{ number_format($balanceData['bank_inflow_manual'] ?? 0, 0, ',', '.') }}
                        + QRIS Rp{{ number_format($balanceData['bank_pos_sales'] ?? 0, 0, ',', '.') }}
                        &minus; Keluar Rp{{ number_format($balanceData['bank_outflow'] ?? 0, 0, ',', '.') }}
                        @if(($balanceData['bank_account'] ?? 0) < 0)
                            &bull; <strong class="text-amber-700">Kurang Rp{{ number_format(abs($balanceData['bank_account']), 0, ',', '.') }}</strong>
                        @endif
                    </span>
                </div>
                <button type="button"
                        @click="openCapitalModal('BANK_ACCOUNT', 'OTHER_INCOME', 'Input Saldo Rekening Bank', 'Saldo / topup rekening bank usaha')"
                        class="px-2.5 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-bold shrink-0 transition">
                    + Isi Rekening
                </button>
            </div>

            <div class="bg-white rounded-2xl border border-teal-200/80 p-4 shadow-xs flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-teal-700 block">Saldo Cash di Kasir</span>
                    <div class="mt-1 font-mono tabular-nums text-lg sm:text-xl font-bold {{ ($balanceData['cash_kasir'] ?? 0) >= 0 ? 'text-slate-900' : 'text-amber-700' }}">
                        Rp{{ number_format(max(0, $balanceData['cash_kasir'] ?? 0), 0, ',', '.') }}
                    </div>
                    <span class="text-[10px] text-slate-500 block mt-0.5 leading-relaxed">
                        Masuk Rp{{ number_format($balanceData['cash_inflow_manual'] ?? 0, 0, ',', '.') }}
                        + Tunai Rp{{ number_format($balanceData['cash_pos_sales'] ?? 0, 0, ',', '.') }}
                        &minus; Keluar Rp{{ number_format($balanceData['cash_outflow'] ?? 0, 0, ',', '.') }}
                        @if(($balanceData['cash_kasir'] ?? 0) < 0)
                            &bull; <strong class="text-amber-700">Kurang Rp{{ number_format(abs($balanceData['cash_kasir']), 0, ',', '.') }}</strong>
                        @endif
                    </span>
                </div>
                <button type="button"
                        @click="openCapitalModal('CASH_DRAWER', 'OTHER_INCOME', 'Input Saldo Cash di Kasir', 'Saldo awal / tambah cash laci kasir')"
                        class="px-2.5 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-700 text-[11px] font-bold shrink-0 transition">
                    + Isi Cash
                </button>
            </div>

            <div class="bg-slate-900 text-white rounded-2xl p-4 shadow-xs flex items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-300 block">Total Saldo Keseluruhan</span>
                    <div class="mt-1 font-mono tabular-nums text-lg sm:text-xl font-bold text-white">
                        Rp{{ number_format(max(0, $balanceData['total'] ?? 0), 0, ',', '.') }}
                    </div>
                    <span class="text-[10px] text-slate-300 block mt-0.5">
                        Rekening Bank + Cash Kasir (mulai 30 Nov 2026)
                    </span>
                </div>
                <a href="{{ route('backoffice.cashflow.index') }}"
                   class="px-2.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-[11px] font-semibold shrink-0 transition">
                    Buku Kas &rarr;
                </a>
            </div>
        </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 {{ $canOwner ? 'xl:grid-cols-5' : 'lg:grid-cols-3' }} gap-3.5">
            @if($canOwner)
            <!-- 1. Modal Keseluruhan (Lintas Tanggal/Bulan) -->
            <div class="bg-white rounded-2xl border border-sky-200/80 p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700">Modal Keseluruhan</span>
                        <button type="button" @click="openCapitalModal('CASH_DRAWER', 'CAPITAL_IN', 'Catat Modal Awal / Suntik Dana', 'Suntik modal belanja / operasional')" class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 transition">+ Isi Modal</button>
                    </div>
                    <div class="mt-2 font-mono tabular-nums text-xl sm:text-2xl font-bold text-slate-900">
                        Rp{{ number_format($modalTotalAllTime, 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-slate-500 mt-1 block">
                        Rekening Rp{{ number_format($modalData['bank_account'] ?? 0, 0, ',', '.') }} &bull; Kasir Rp{{ number_format(($modalData['cash_drawer'] ?? 0) + ($modalData['petty_cash'] ?? 0), 0, ',', '.') }}
                    </span>
                </div>
                <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">Masuk Hari Ini:</span>
                    <span class="font-mono font-bold text-sky-700">Rp{{ number_format($todayModalAwal ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            @endif

            <!-- 2. Omset Hari Ini -->
            <div class="bg-white rounded-2xl border border-emerald-200/80 p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Omset Hari Ini</span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700">Gross</span>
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

            <!-- 3. Restock Hari Ini -->
            <div class="bg-white rounded-2xl border border-rose-200/80 p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Restock Hari Ini</span>
                        <a href="{{ route('backoffice.restock') }}" class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 transition">+ Catat</a>
                    </div>
                    <div class="mt-2 font-mono tabular-nums text-xl sm:text-2xl font-bold text-rose-600">
                        Rp{{ number_format($todayRestockExpense ?? 0, 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-slate-500 mt-1 block">Belanja bahan &amp; nota hari ini</span>
                </div>
                <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">Restock Bulan Ini:</span>
                    <span class="font-mono font-bold text-rose-600">Rp{{ number_format($monthRestockExpense ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            @if($canOwner)
            <!-- 4. Bayar Gaji -->
            <div class="bg-white rounded-2xl border border-amber-200/80 p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Bayar Gaji</span>
                        <a href="{{ route('backoffice.employees.index', ['month' => $selectedMonth ?? date('Y-m')]) }}" class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 transition">Kelola</a>
                    </div>
                    <div class="mt-2 font-mono tabular-nums text-xl sm:text-2xl font-bold text-amber-700">
                        Rp{{ number_format($monthEmployeePayroll ?? 0, 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-slate-500 mt-1 block">
                        Gaji terhitung ({{ $periodLabel->translatedFormat('M Y') }})
                    </span>
                </div>
                <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">Sudah Dibayar:</span>
                    <span class="font-mono font-bold text-emerald-700">Rp{{ number_format($monthPayrollPaid ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 5. Nett & Gross -->
            <div class="bg-emerald-50/70 rounded-2xl border border-emerald-300/80 p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Nett &amp; Gross</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-white text-emerald-700 border border-emerald-200">50:50 Split</span>
                    </div>
                    @if($monthNettNum >= 0)
                        <div class="mt-2 font-mono tabular-nums text-xl sm:text-2xl font-bold text-emerald-800">
                            Rp{{ number_format($monthNettNum, 0, ',', '.') }}
                        </div>
                        <span class="text-[11px] text-emerald-900/75 mt-1 block">
                            Nett Bulan Ini (Gross Rp{{ number_format($monthRevenue ?? 0, 0, ',', '.') }})
                        </span>
                    @else
                        <div class="mt-2 font-mono tabular-nums text-xl sm:text-2xl font-bold text-emerald-800">
                            Rp{{ number_format(max(0, $monthNettWithModal), 0, ',', '.') }}
                        </div>
                        <span class="text-[11px] text-emerald-900/75 mt-1 block">
                            Sisa Dana (+Modal) &bull; Gross Rp{{ number_format($monthRevenue ?? 0, 0, ',', '.') }}
                        </span>
                    @endif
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
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Perhitungan Bagi Hasil (Modal Awal, Nett &amp; Gross &mdash; Tanpa H-1)
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Kas harian dihitung dari Modal + Omset Hari Ini dikurangi Restock, Gaji, &amp; Operasional. Bagi hasil {{ $periodLabel->translatedFormat('F Y') }} ditarik mulai {{ $periodStart->translatedFormat('d M Y') }}.
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="openCapitalModal('CASH_DRAWER', 'CAPITAL_IN', 'Catat Modal Awal / Suntik Dana', 'Suntik modal belanja & operasional')" class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition shadow-xs">
                        + Input Modal Awal
                    </button>
                    <a href="{{ route('backoffice.dashboard.export-excel', ['month' => $selectedMonth ?? date('Y-m')]) }}"
                       class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs">
                        Unduh Laporan (.xls)
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Box A: Modal Keseluruhan, Omset, Restock, Gaji -> Nett Hari Ini -->
                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between font-bold text-slate-800 border-b border-slate-200/80 pb-2">
                        <span>1. Ringkasan Kas Hari Ini ({{ \Carbon\Carbon::today()->translatedFormat('d M Y') }})</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-200">Harian</span>
                    </div>

                    <div class="flex justify-between">
                        <span class="text-slate-600 font-medium">Modal Keseluruhan (Semua Periode):</span>
                        <span class="font-mono font-bold text-sky-700">Rp{{ number_format($modalTotalAllTime, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Omset Hari Ini (Gross):</span>
                        <span class="font-mono font-bold text-slate-900">Rp{{ number_format($todayRevenue ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-rose-600">
                        <span>Pengeluaran Restock Hari Ini:</span>
                        <span class="font-mono font-bold">Rp{{ number_format($todayRestockExpense ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-amber-700">
                        <span>Bayar Gaji Hari Ini:</span>
                        <span class="font-mono font-bold">Rp{{ number_format($todaySalaryExpense ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @if(($todayOtherExpense ?? 0) > 0)
                    <div class="flex justify-between text-rose-600">
                        <span>Operasional Lain Hari Ini:</span>
                        <span class="font-mono font-bold">Rp{{ number_format($todayOtherExpense ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between pt-2 border-t border-slate-200/80 font-bold text-slate-800">
                        <span>Sisa Kas Hari Ini (+Modal):</span>
                        <span class="font-mono text-emerald-700">Rp{{ number_format(max(0, $todayNettWithModal), 0, ',', '.') }}</span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2">
                        <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                            <span class="text-[10px] text-slate-500 block font-semibold">Gross Hari Ini</span>
                            <span class="font-mono font-bold text-sm text-slate-800">Rp{{ number_format($todayRevenue ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-sky-50/70 border border-sky-200">
                            <span class="text-[10px] text-sky-800 block font-semibold">Laba Usaha Hari Ini</span>
                            <span class="font-mono font-bold text-sm text-sky-700">Rp{{ number_format(max(0, $todayNetRevenue ?? 0), 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Box B: Nett, Gross & Split Bulanan (Periode Terpilih) -->
                <div class="p-4 rounded-xl bg-emerald-50/40 border border-emerald-200/80 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between font-bold text-emerald-900 border-b border-emerald-200/60 pb-2">
                        <span>2. Nett, Gross &amp; Split ({{ $periodLabel->translatedFormat('F Y') }})</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800">Mulai {{ $periodStart->format('d M') }}</span>
                    </div>

                    <div class="flex justify-between">
                        <span class="text-slate-600">Omset Kotor / Gross ({{ $periodLabel->translatedFormat('M Y') }}):</span>
                        <span class="font-mono font-bold text-slate-900">Rp{{ number_format($splitBillMonth['total_omset'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-rose-600">
                        <span>Pengeluaran Restock (Bukti Nota):</span>
                        <span class="font-mono font-bold">Rp{{ number_format($splitBillMonth['restock_expense'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @if(($splitBillMonth['operational_expense'] ?? 0) > 0)
                    <div class="flex justify-between text-rose-600">
                        <span>Operasional Lainnya:</span>
                        <span class="font-mono font-bold">Rp{{ number_format($splitBillMonth['operational_expense'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between text-amber-700">
                        <a href="{{ route('backoffice.employees.index', ['month' => $selectedMonth ?? date('Y-m')]) }}" class="hover:underline">Bayar Gaji Karyawan (Harian &times; Masuk) &rarr;:</a>
                        <span class="font-mono font-bold">Rp{{ number_format($splitBillMonth['employee_payroll'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-[11px] text-slate-500">
                        <span>Status Gaji: Dibayar Rp{{ number_format($monthPayrollPaid ?? 0, 0, ',', '.') }} &bull; Sisa Rp{{ number_format($monthPayrollUnpaid ?? 0, 0, ',', '.') }}</span>
                        <span class="text-sky-700 font-semibold">Modal: Rp{{ number_format($modalTotalAllTime, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-emerald-200/70 font-bold text-slate-900">
                        @if($monthNettNum >= 0)
                            <span>Nett (Laba Bersih Siap Split):</span>
                            <span class="font-mono text-emerald-700">Rp{{ number_format($monthNettNum, 0, ',', '.') }}</span>
                        @else
                            <span>Sisa Dana Bulan Ini (+Modal):</span>
                            <span class="font-mono text-emerald-700">Rp{{ number_format(max(0, $monthNettWithModal), 0, ',', '.') }}</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2">
                        <div class="p-2.5 rounded-xl bg-white border border-emerald-200">
                            <span class="text-[10px] text-slate-500 block font-semibold">50% Pengelola (dari Nett)</span>
                            <span class="font-mono font-bold text-sm text-emerald-700">Rp{{ number_format($splitBillMonth['share_pengelola'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-white border border-emerald-200">
                            <span class="text-[10px] text-slate-500 block font-semibold">50% Pemilik Usaha (dari Nett)</span>
                            <span class="font-mono font-bold text-sm text-emerald-700">Rp{{ number_format($splitBillMonth['share_investor'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Riwayat & Sumber Modal Keseluruhan (Lintas Tanggal/Bulan agar suntik modal tgl 30/31 tetap tercatat) -->
            <div class="pt-3 border-t border-slate-100 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">Catatan Modal Keseluruhan &amp; Sumber Dana</h3>
                        <p class="text-[11px] text-slate-500">Semua suntik modal tercatat lintas tanggal/bulan (contoh: modal masuk tgl 30/31 untuk belanja tgl 1 tetap tampil).</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                        <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-semibold border border-indigo-200">
                            Rekening Bank: Rp{{ number_format($modalData['bank_account'] ?? 0, 0, ',', '.') }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-teal-50 text-teal-700 font-semibold border border-teal-200">
                            Laci Kasir: Rp{{ number_format($modalData['cash_drawer'] ?? 0, 0, ',', '.') }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 font-semibold border border-amber-200">
                            Petty Cash: Rp{{ number_format($modalData['petty_cash'] ?? 0, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                @if(($modalData['history'] ?? collect())->isNotEmpty())
                <div class="overflow-x-auto border border-slate-200/70 rounded-xl">
                    <table class="w-full text-left text-xs min-w-[520px]">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 border-b border-slate-200/80">
                            <tr>
                                <th class="py-2 px-3">Tanggal</th>
                                <th class="py-2 px-3">Sumber Dana</th>
                                <th class="py-2 px-3">Keterangan Suntik Modal</th>
                                <th class="py-2 px-3 text-right">Nominal</th>
                                <th class="py-2 px-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($modalData['history'] as $cap)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-2 px-3 font-mono text-slate-600 whitespace-nowrap">{{ $cap->transaction_date?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="py-2 px-3">
                                        @switch($cap->source_account)
                                            @case('BANK_ACCOUNT')
                                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Rekening Bank</span>
                                                @break
                                            @case('PETTY_CASH')
                                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Petty Cash</span>
                                                @break
                                            @default
                                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200">Laci Kasir (Cash)</span>
                                        @endswitch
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
                            <label class="block font-bold text-slate-700 mb-1">Sumber / Masuk ke Kas</label>
                            <select name="source_account" x-model="modalAccount" required class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 w-full text-xs font-medium">
                                <option value="CASH_DRAWER">Laci Kasir (Cash di Kasir)</option>
                                <option value="BANK_ACCOUNT">Rekening Bank</option>
                                <option value="PETTY_CASH">Petty Cash / Kas Kecil</option>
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
        @endif
    </div>
</x-app-layout>

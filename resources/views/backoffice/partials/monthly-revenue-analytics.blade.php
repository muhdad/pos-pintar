@php
    $ma = $monthlyAnalytics ?? [];
    $maPeriodLabel = $ma['period_label'] ?? date('F Y');
    $maPrevLabel = $ma['prev_period_label'] ?? 'Bulan Lalu';
    $maRevenue = (float) ($ma['current_revenue'] ?? 0);
    $maPrevRevenue = (float) ($ma['prev_revenue'] ?? 0);
    $maGrowthPct = $ma['mom_growth_pct'] ?? null;
    $maDailyTrend = $ma['daily_trend'] ?? [];
    $maPeakDay = $ma['peak_day'] ?? null;
    $maDonut = $ma['donut'] ?? [];
    $maCircumference = $maDonut['circumference'] ?? 314.16;
    $maCashPct = (float) ($ma['cash_pct'] ?? 0);
    $maNonCashPct = (float) ($ma['non_cash_pct'] ?? 0);
    $maNettMarginPct = (float) ($ma['nett_margin_pct'] ?? 0);
    $maRestockRatioPct = (float) ($ma['restock_ratio_pct'] ?? 0);
    $showFinanceOwner = $canOwner ?? true;
    $grossMenuMarginPct = $grossMarginPct ?? null;
@endphp

<div id="grafik-bulanan" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-5 scroll-mt-4">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-100">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                <h2 class="text-sm sm:text-base font-bold text-slate-900">
                    Grafik &amp; Persentase Pendapatan Bulan Ini
                </h2>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">
                    {{ $maPeriodLabel }} &bull; Mulai Tgl 1
                </span>
            </div>
            <p class="text-[11px] text-slate-500 mt-0.5">
                Tren omset harian tanggal 1 s/d {{ $ma['days_in_month'] ?? 31 }}, komposisi metode bayar, dan persentase laba bersih bulan berjalan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($maGrowthPct !== null)
                @php
                    $isUp = $maGrowthPct >= 0;
                @endphp
                <div class="px-3 py-1.5 rounded-xl border text-xs font-bold flex items-center gap-1.5 {{ $isUp ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-700' }}">
                    <span>{{ $isUp ? '▲' : '▼' }}</span>
                    <span class="font-mono">
                        {{ $isUp ? '+' . number_format($maGrowthPct, 1) . '%' : 'Turun ' . number_format(abs($maGrowthPct), 1) . '%' }}
                    </span>
                    <span class="font-normal text-[10px] opacity-80">vs {{ $maPrevLabel }} (Rp{{ number_format($maPrevRevenue, 0, ',', '.') }})</span>
                </div>
            @else
                <div class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-600 text-[11px] font-semibold">
                    Perbandingan vs {{ $maPrevLabel }}: Belum ada omset bulan lalu
                </div>
            @endif
        </div>
    </div>

    <!-- Main Content: Daily Bar Chart (Left 7 cols) + Percentage Breakdown (Right 5 cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <!-- Left: Daily Revenue Bar Chart -->
        <div class="lg:col-span-7 flex flex-col justify-between bg-slate-50/60 rounded-xl border border-slate-200/70 p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-800">Grafik Omset Harian (Tgl 1 &ndash; {{ $ma['days_in_month'] ?? 31 }})</h3>
                    <span class="text-[11px] text-slate-500">
                        Total: <strong class="font-mono text-emerald-700">Rp{{ number_format($maRevenue, 0, ',', '.') }}</strong>
                        &bull; {{ number_format($ma['orders_count'] ?? 0, 0, ',', '.') }} transaksi ({{ $ma['active_days_count'] ?? 0 }} hari aktif)
                    </span>
                </div>
                @if(!empty($maPeakDay))
                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 font-mono">
                        Puncak {{ $maPeakDay['label'] }}: Rp{{ number_format($maPeakDay['revenue'], 0, ',', '.') }}
                    </span>
                @endif
            </div>

            <!-- Bar Chart Area -->
            <div class="overflow-x-auto pb-1">
                <div class="min-w-[460px]">
                    <div class="flex items-end gap-1 h-40 pt-6 px-1 pb-1 border-b border-slate-200">
                        @foreach($maDailyTrend as $dayItem)
                            @php
                                $barColor = 'bg-slate-200';
                                if (($dayItem['revenue'] ?? 0) > 0) {
                                    $barColor = !empty($dayItem['is_peak'])
                                        ? 'bg-amber-500 hover:bg-amber-600'
                                        : (!empty($dayItem['is_today']) ? 'bg-sky-600 hover:bg-sky-700' : 'bg-emerald-500 hover:bg-emerald-600');
                                } elseif (!empty($dayItem['is_today'])) {
                                    $barColor = 'bg-sky-200';
                                } elseif (!empty($dayItem['is_future'])) {
                                    $barColor = 'bg-slate-100';
                                }
                            @endphp
                            <div class="flex-1 flex flex-col items-center justify-end h-full group relative">
                                <div class="hidden group-hover:block absolute bottom-full mb-1.5 z-20 bg-slate-900 text-white text-[10px] py-1 px-2 rounded-lg whitespace-nowrap shadow-md pointer-events-none font-mono">
                                    <div class="font-bold">{{ $dayItem['label'] }}</div>
                                    <div>Rp{{ number_format($dayItem['revenue'], 0, ',', '.') }} ({{ $dayItem['orders_count'] }} trx)</div>
                                </div>
                                <div class="w-full rounded-t-md transition-all duration-200 {{ $barColor }}"
                                     style="height: {{ $dayItem['height_pct'] }}%"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between text-[9px] text-slate-400 font-mono mt-1.5 px-0.5">
                        @foreach($maDailyTrend as $dayItem)
                            <span class="flex-1 text-center">
                                @if(in_array($dayItem['day'], [1, 5, 10, 15, 20, 25], true) || $dayItem['day'] === ($ma['days_in_month'] ?? 31))
                                    {{ $dayItem['day'] }}
                                @endif
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Legend + Daily Averages -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/70 text-[11px]">
                <div class="flex flex-wrap items-center gap-3 text-[10px] text-slate-500">
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-xs bg-emerald-500"></span> Omset Harian</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-xs bg-amber-500"></span> Hari Puncak</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-xs bg-sky-600"></span> Hari Ini</span>
                </div>
                <div class="flex flex-wrap items-center gap-3 font-mono text-[11px] text-slate-700">
                    <span>Rata-rata/Hari: <strong>Rp{{ number_format($ma['avg_daily_revenue'] ?? 0, 0, ',', '.') }}</strong></span>
                    <span>&bull;</span>
                    <span>Rata-rata/Struk: <strong>Rp{{ number_format($ma['avg_order_value'] ?? 0, 0, ',', '.') }}</strong></span>
                </div>
            </div>
        </div>

        <!-- Right: Percentage Breakdown (Donut + Payment Mix) -->
        <div class="lg:col-span-5 flex flex-col justify-between gap-4">
            @if($showFinanceOwner)
            <!-- Monthly Nett vs Expenses Donut -->
            <div class="bg-emerald-50/40 rounded-xl border border-emerald-200/80 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-emerald-950">Persentase Omset Mandiri Bulan Ini</h3>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-white text-emerald-700 border border-emerald-200">Gross = 100%</span>
                </div>

                <div class="flex flex-col sm:flex-row items-center gap-4">
                    <div class="relative w-32 h-32 shrink-0">
                        <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90">
                            <circle cx="60" cy="60" r="50" fill="none" stroke="#E2E8F0" stroke-width="14" />
                            @foreach(['nett', 'salary', 'operational'] as $sliceKey)
                                @php $slice = $maDonut[$sliceKey] ?? null; @endphp
                                @if(!empty($slice) && ($slice['stroke_length'] ?? 0) > 0)
                                    <circle cx="60" cy="60" r="50" fill="none"
                                            stroke="{{ $slice['color'] }}"
                                            stroke-width="14"
                                            stroke-dasharray="{{ $slice['stroke_length'] }} {{ $maCircumference }}"
                                            stroke-dashoffset="{{ $slice['stroke_offset'] }}" />
                                @endif
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-2">
                            <span class="text-[9px] font-bold uppercase text-slate-500">Margin Nett</span>
                            <span class="font-mono text-sm font-extrabold {{ $maNettMarginPct >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ number_format($maNettMarginPct, 1) }}%
                            </span>
                        </div>
                    </div>

                    <div class="flex-1 w-full space-y-2 text-[11px]">
                        @foreach(['nett', 'salary', 'operational'] as $sliceKey)
                            @php $slice = $maDonut[$sliceKey] ?? null; @endphp
                            @if(!empty($slice))
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $slice['color'] }}"></span>
                                        <span class="text-slate-700 font-medium truncate">{{ $slice['label'] }}</span>
                                    </div>
                                    <div class="text-right font-mono shrink-0">
                                        <span class="font-bold text-slate-900">{{ number_format($slice['percentage'], 1) }}%</span>
                                        <span class="text-[10px] text-slate-500 block">Rp{{ number_format($slice['amount'], 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                <div class="pt-2 border-t border-emerald-200/70 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                    <span class="text-slate-600">
                        Rasio Belanja Restock (BCA) vs Omset:
                        <strong class="font-mono text-rose-600">{{ number_format($maRestockRatioPct, 1) }}%</strong>
                        <span class="text-[10px] text-slate-400">(Rp{{ number_format($ma['month_restock'] ?? 0, 0, ',', '.') }})</span>
                    </span>
                    @if($grossMenuMarginPct !== null)
                        <span class="text-slate-600">
                            Margin HPP Menu: <strong class="font-mono text-emerald-700">{{ number_format($grossMenuMarginPct, 1) }}%</strong>
                        </span>
                    @endif
                </div>
            </div>
            @endif

            <!-- Payment Method Split Bulan Ini -->
            <div class="bg-slate-50/80 rounded-xl border border-slate-200/80 p-4 space-y-2.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-800">Komposisi Pembayaran Bulan Ini</h3>
                    <span class="font-mono text-[11px] font-bold text-slate-700">100%</span>
                </div>

                <div class="w-full h-3 rounded-full bg-slate-200 overflow-hidden flex">
                    @if($maCashPct > 0)
                        <div class="h-full bg-emerald-500 transition-all" style="width: {{ $maCashPct }}%" title="Tunai {{ $maCashPct }}%"></div>
                    @endif
                    @if($maNonCashPct > 0)
                        <div class="h-full bg-sky-500 transition-all" style="width: {{ $maNonCashPct }}%" title="QRIS / Non-Tunai {{ $maNonCashPct }}%"></div>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2 text-[11px]">
                    <div class="p-2.5 rounded-xl bg-white border border-slate-200/80">
                        <div class="flex items-center gap-1.5 text-slate-600 font-semibold">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Tunai (Cash)</span>
                        </div>
                        <div class="mt-1 flex items-baseline justify-between gap-1 font-mono">
                            <span class="font-bold text-slate-900">{{ number_format($maCashPct, 1) }}%</span>
                            <span class="text-[10px] text-slate-500">Rp{{ number_format($ma['cash_revenue'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-white border border-slate-200/80">
                        <div class="flex items-center gap-1.5 text-slate-600 font-semibold">
                            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                            <span>QRIS / Non-Tunai</span>
                        </div>
                        <div class="mt-1 flex items-baseline justify-between gap-1 font-mono">
                            <span class="font-bold text-slate-900">{{ number_format($maNonCashPct, 1) }}%</span>
                            <span class="text-[10px] text-slate-500">Rp{{ number_format($ma['non_cash_revenue'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

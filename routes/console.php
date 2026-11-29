<?php

use App\Models\Tenant;
use App\Services\Hr\PayrollService;
use Carbon\Carbon;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Buka Buku Periode Baru Otomatis Setiap Tanggal 1 Awal Bulan (Inisialisasi Index Karyawan & Periode Bersih)
Artisan::command('app:monthly-rollover', function (PayrollService $payrollService) {
    $periodMonth = Carbon::now()->format('Y-m');
    foreach (Tenant::with('outlets')->get() as $tenant) {
        foreach ($tenant->outlets as $outlet) {
            $payrollService->ensureMonthlyPayrolls($tenant->id, $outlet->id, $periodMonth);
        }
    }
    $this->info("Buku periode baru {$periodMonth} berhasil disiapkan untuk seluruh cabang.");
})->purpose('Siapkan buku periode & index penggajian bulan baru otomatis setiap tanggal 1');

// Jadwalkan kalkulasi insight bisnis AI setiap malam setelah jam operasional
Schedule::command('app:generate-ai-insights')->dailyAt('23:30');

// Jalankan pembukaan buku periode baru otomatis setiap tanggal 1 pukul 00:05
Schedule::command('app:monthly-rollover')->monthlyOn(1, '00:05');

<?php

use App\Models\WeeklySchedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('jadwal:buat-sesi {--hari=7 : Jumlah hari ke depan}', function () {
    $jumlah = WeeklySchedule::buatSesi(today(), (int) $this->option('hari'));
    $this->info("{$jumlah} sesi praktik baru dibuat.");
})->purpose('Membuat sesi praktik harian dari pola jadwal mingguan dokter');

// Dijalankan otomatis tiap hari bila scheduler aktif (php artisan schedule:work)
Schedule::command('jadwal:buat-sesi')->dailyAt('00:05');

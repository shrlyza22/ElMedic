<?php

use App\Models\WeeklySchedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('jadwal:buat-sesi {--hari=7 : Jumlah hari ke depan}', function () {
    $jumlah = WeeklySchedule::buatSesi(today(), (int) $this->option('hari'));
    $this->info("{$jumlah} sesi praktik baru dibuat.");
})->purpose('Membuat sesi praktik harian dari pola jadwal mingguan dokter');

Artisan::command('antrean:tutup-sesi', function () {
    $jumlah = \App\Models\Queue::tutupSesiBerakhir();
    $this->info("{$jumlah} antrean ditandai tidak hadir.");
})->purpose('Menandai antrean yang sesinya sudah berakhir sebagai TIDAK_HADIR');

Schedule::command('antrean:tutup-sesi')->everyFifteenMinutes();

// Untuk uji coba di luar jam/hari praktik (misal hari Minggu atau malam hari)
Artisan::command('jadwal:sesi-uji {--jam=4 : Lama sesi dalam jam}', function () {
    $mulai = now()->startOfMinute();
    $selesai = $mulai->copy()->addHours((int) $this->option('jam'));
    $dibuat = 0;
    foreach (\App\Models\User::where('role', 'dokter')->get() as $dokter) {
        $ada = \App\Models\Schedule::where('doctor_id', $dokter->id)
            ->where('mulai_pada', '<=', $mulai)->where('selesai_pada', '>', $mulai)->exists();
        if ($ada) continue;
        \App\Models\Schedule::create([
            'doctor_id' => $dokter->id,
            'mulai_pada' => $mulai,
            'selesai_pada' => $selesai,
            'kuota' => 20,
            'status' => 'DIBUKA',
        ]);
        $dibuat++;
    }
    $this->info("{$dibuat} sesi uji dibuka: {$mulai->format('H:i')}–{$selesai->format('H:i')} hari ini.");
})->purpose('Membuka sesi uji coba mulai sekarang untuk semua dokter');

// Dijalankan otomatis tiap hari bila scheduler aktif (php artisan schedule:work)
Schedule::command('jadwal:buat-sesi')->dailyAt('00:05');

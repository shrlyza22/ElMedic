<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\ResepsionisController;
use App\Http\Controllers\DokterController;

Route::get('/', fn() => redirect()->route('login'));
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/profil/lengkapi', [AuthController::class, 'lengkapiProfil'])->name('profil.lengkapi');

    // Role: Mahasiswa
    Route::middleware('role:mahasiswa')->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('/dashboard', [MahasiswaController::class, 'dashboard'])->name('dashboard');
        Route::get('/dokter', [MahasiswaController::class, 'daftarDokter'])->name('dokter');
        Route::post('/antrean', [MahasiswaController::class, 'pesanAntrean'])->name('antrean.pesan');
        Route::get('/riwayat', [MahasiswaController::class, 'riwayat'])->name('riwayat');
        Route::post('/ulasan/{queue}', [MahasiswaController::class, 'beriUlasan'])->name('ulasan');
        Route::get('/sks/{sickNote}/unduh', [MahasiswaController::class, 'unduhSKS'])->name('sks.unduh');
    });

    // Role: Resepsionis
    Route::middleware('role:resepsionis')->prefix('resepsionis')->name('resepsionis.')->group(function () {
        Route::get('/dashboard', [ResepsionisController::class, 'dashboard'])->name('dashboard');
        Route::post('/panggil/{schedule}', [ResepsionisController::class, 'panggilAntrean'])->name('panggil');
        Route::post('/tidak-hadir/{queue}', [ResepsionisController::class, 'tandaiTidakHadir'])->name('tidak_hadir');
        Route::post('/walk-in', [ResepsionisController::class, 'daftarWalkIn'])->name('walkin');
        Route::get('/jadwal', [ResepsionisController::class, 'kelolaJadwal'])->name('jadwal');
        Route::post('/jadwal', [ResepsionisController::class, 'storeJadwalMingguan'])->name('jadwal.store');
        Route::post('/holiday', [ResepsionisController::class, 'storeHoliday'])->name('holiday.store');
        Route::get('/resep-sks', [ResepsionisController::class, 'resepDanSKS'])->name('resep_sks');
        Route::post('/resep/{prescription}/konfirmasi', [ResepsionisController::class, 'konfirmasiResep'])->name('resep.konfirmasi');
        Route::post('/sks/{sickNote}/terbitkan', [ResepsionisController::class, 'terbitkanSKS'])->name('sks.terbitkan');
    });

    // Role: Dokter
    Route::middleware('role:dokter')->prefix('dokter')->name('dokter.')->group(function () {
        Route::get('/dashboard', [DokterController::class, 'dashboard'])->name('dashboard');
        Route::get('/periksa/{queue}', [DokterController::class, 'mulaiPeriksa'])->name('periksa');
        Route::post('/periksa/{queue}', [DokterController::class, 'simpanPemeriksaan'])->name('periksa.simpan');
    });
});

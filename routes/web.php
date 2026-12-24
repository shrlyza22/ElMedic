<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\ResepsionisController;
use App\Http\Controllers\DokterController;

Route::get('/', fn() => redirect()->route('login'));
Route::get('/bahasa/{bahasa}', fn(string $bahasa) => back(fallback: route('login'))->withCookie(cookie()->forever('bahasa', $bahasa)))
    ->whereIn('bahasa', \App\Http\Middleware\SetLocale::BAHASA)->name('bahasa');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfilController::class, 'show'])->name('profil');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');
    Route::post('/profil/lengkapi', [AuthController::class, 'lengkapiProfil'])->name('profil.lengkapi');

    // Role: Mahasiswa
    Route::middleware('role:mahasiswa')->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('/dashboard', [MahasiswaController::class, 'dashboard'])->name('dashboard');
        Route::get('/dokter', [MahasiswaController::class, 'daftarDokter'])->name('dokter');
        Route::post('/antrean', [MahasiswaController::class, 'pesanAntrean'])->name('antrean.pesan');
        Route::patch('/antrean/{queue}/batal', [MahasiswaController::class, 'batalkanAntrean'])->name('antrean.batal');
        Route::get('/riwayat', [MahasiswaController::class, 'riwayat'])->name('riwayat');
        Route::post('/ulasan/{queue}', [MahasiswaController::class, 'beriUlasan'])->name('ulasan');
        Route::delete('/ulasan/{queue}', [MahasiswaController::class, 'hapusUlasan'])->name('ulasan.hapus');
        Route::get('/sks/{sickNote}/unduh', [MahasiswaController::class, 'unduhSKS'])->name('sks.unduh');
        Route::get('/resep/{medicalRecord}/unduh', [MahasiswaController::class, 'unduhResep'])->name('resep.unduh');
    });

    // Role: Resepsionis
    Route::middleware('role:resepsionis')->prefix('resepsionis')->name('resepsionis.')->group(function () {
        Route::get('/dashboard', [ResepsionisController::class, 'dashboard'])->name('dashboard');
        Route::post('/panggil/{schedule}', [ResepsionisController::class, 'panggilAntrean'])->name('panggil');
        Route::post('/tidak-hadir/{queue}', [ResepsionisController::class, 'tandaiTidakHadir'])->name('tidak_hadir');
        Route::post('/walk-in', [ResepsionisController::class, 'daftarWalkIn'])->name('walkin');

        Route::get('/jadwal', [ResepsionisController::class, 'kelolaJadwal'])->name('jadwal');
        Route::post('/dokter', [ResepsionisController::class, 'storeDokter'])->name('dokter.store');
        Route::put('/dokter/{doctor}', [ResepsionisController::class, 'updateDokter'])->name('dokter.update');
        Route::delete('/dokter/{doctor}', [ResepsionisController::class, 'destroyDokter'])->name('dokter.destroy');

        Route::post('/jadwal', [ResepsionisController::class, 'storeJadwalMingguan'])->name('jadwal.store');
        Route::put('/jadwal/{weeklySchedule}', [ResepsionisController::class, 'updateJadwalMingguan'])->name('jadwal.update');
        Route::delete('/jadwal/{weeklySchedule}', [ResepsionisController::class, 'destroyJadwalMingguan'])->name('jadwal.destroy');

        Route::post('/sesi', [ResepsionisController::class, 'storeSesi'])->name('sesi.store');
        Route::post('/sesi/otomatis', [ResepsionisController::class, 'buatSesiOtomatis'])->name('sesi.otomatis');
        Route::put('/sesi/{schedule}', [ResepsionisController::class, 'updateSesi'])->name('sesi.update');
        Route::patch('/sesi/{schedule}/toggle', [ResepsionisController::class, 'toggleSesi'])->name('sesi.toggle');
        Route::delete('/sesi/{schedule}', [ResepsionisController::class, 'destroySesi'])->name('sesi.destroy');

        Route::post('/holiday', [ResepsionisController::class, 'storeHoliday'])->name('holiday.store');
        Route::put('/holiday/{holiday}', [ResepsionisController::class, 'updateHoliday'])->name('holiday.update');
        Route::delete('/holiday/{holiday}', [ResepsionisController::class, 'destroyHoliday'])->name('holiday.destroy');

        Route::get('/resep-sks', [ResepsionisController::class, 'resepDanSKS'])->name('resep_sks');
        Route::post('/resep/{prescription}/konfirmasi', [ResepsionisController::class, 'konfirmasiResep'])->name('resep.konfirmasi');
        Route::post('/resep/{prescription}/revisi', [ResepsionisController::class, 'mintaRevisiResep'])->name('resep.revisi');
        Route::post('/sks/{sickNote}/terbitkan', [ResepsionisController::class, 'terbitkanSKS'])->name('sks.terbitkan');

        Route::get('/ulasan', [ResepsionisController::class, 'daftarUlasan'])->name('ulasan');
        Route::patch('/ulasan/{review}/toggle', [ResepsionisController::class, 'toggleUlasan'])->name('ulasan.toggle');
    });

    // Role: Dokter
    Route::middleware('role:dokter')->prefix('dokter')->name('dokter.')->group(function () {
        Route::get('/dashboard', [DokterController::class, 'dashboard'])->name('dashboard');
        Route::get('/periksa/{queue}', [DokterController::class, 'mulaiPeriksa'])->name('periksa');
        Route::post('/periksa/{queue}', [DokterController::class, 'simpanPemeriksaan'])->name('periksa.simpan');
        Route::get('/riwayat', [DokterController::class, 'riwayat'])->name('riwayat');
        Route::put('/rekam-medis/{medicalRecord}', [DokterController::class, 'updateRekamMedis'])->name('rekam_medis.update');
        Route::put('/resep/{prescription}', [DokterController::class, 'updateResep'])->name('resep.update');
        Route::post('/rekam-medis/{medicalRecord}/sks', [DokterController::class, 'ajukanSKS'])->name('sks.ajukan');
        Route::delete('/resep/{prescription}', [DokterController::class, 'destroyResep'])->name('resep.destroy');
        Route::post('/rekam-medis/{medicalRecord}/resep', [DokterController::class, 'storeResep'])->name('resep.store');
        Route::delete('/rekam-medis/{medicalRecord}/sks', [DokterController::class, 'batalkanSKS'])->name('sks.batal');
    });
});

// Alamat yang tidak dikenal tetap lewat middleware web, jadi halaman 404 ikut bahasa pilihan
Route::fallback(fn() => abort(404));

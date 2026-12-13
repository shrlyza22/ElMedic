<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Queue extends Model {
    protected $fillable = [
        'user_id', 'schedule_id', 'nomor_urut', 'sumber', 'keluhan_awal',
        'status', 'waktu_daftar', 'waktu_dipanggil', 'waktu_mulai_periksa',
        'waktu_selesai_periksa', 'waktu_selesai'
    ];

    protected $casts = [
        'waktu_daftar' => 'datetime',
        'waktu_dipanggil' => 'datetime',
        'waktu_mulai_periksa' => 'datetime',
        'waktu_selesai_periksa' => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    public function mahasiswa() {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function schedule() {
        return $this->belongsTo(Schedule::class);
    }
    public function medicalRecord() {
        return $this->hasOne(MedicalRecord::class);
    }
    public function review() {
        return $this->hasOne(DoctorReview::class);
    }

    /** Toleransi setelah jam sesi selesai sebelum antrean yang belum diperiksa dianggap tidak hadir. */
    public const TOLERANSI_MENIT = 60;

    /**
     * Antrean MENUNGGU/DIPANGGIL yang sesinya sudah lewat (plus toleransi) ditandai TIDAK_HADIR,
     * supaya tidak tampil sebagai tiket aktif selamanya dan tidak memblokir pemesanan berikutnya.
     */
    public static function tutupSesiBerakhir(): int {
        return self::whereIn('status', ['MENUNGGU', 'DIPANGGIL'])
            ->whereHas('schedule', fn($q) => $q->where('selesai_pada', '<', now()->subMinutes(self::TOLERANSI_MENIT)))
            ->update(['status' => 'TIDAK_HADIR', 'waktu_selesai' => now()]);
    }

    public function hitungEstimasi(): int {
        $diDepan = self::where('schedule_id', $this->schedule_id)
            ->where('nomor_urut', '<', $this->nomor_urut)
            ->whereIn('status', ['MENUNGGU', 'DIPANGGIL', 'DIPERIKSA'])
            ->count();

        // Hitung rata-rata durasi periksa dokter (default 10 menit jika belum ada riwayat)
        $selesaiQueues = self::whereHas('schedule', function ($q) {
                $q->where('doctor_id', $this->schedule->doctor_id);
            })
            ->whereNotNull('waktu_mulai_periksa')
            ->whereNotNull('waktu_selesai_periksa')
            ->get();

        $avgMinutes = 10;
        if ($selesaiQueues->count() > 0) {
            $totalMinutes = $selesaiQueues->sum(function ($item) {
                return Carbon::parse($item->waktu_mulai_periksa)
                    ->diffInMinutes(Carbon::parse($item->waktu_selesai_periksa));
            });
            $avgMinutes = max(5, (int) round($totalMinutes / $selesaiQueues->count()));
        }

        return $diDepan * $avgMinutes;
    }
}

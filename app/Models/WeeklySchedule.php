<?php
namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class WeeklySchedule extends Model {
    /** Nama hari sesuai Carbon::dayOfWeek (0 = Minggu). */
    public const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    protected $fillable = ['doctor_id', 'hari', 'jam_mulai', 'jam_selesai', 'lintas_hari', 'kuota'];

    protected $casts = ['lintas_hari' => 'boolean'];

    public function doctor() {
        return $this->belongsTo(User::class, 'doctor_id');
    }
    public function schedules() {
        return $this->hasMany(Schedule::class);
    }

    /** Batas waktu mulai & selesai sesi pola ini pada tanggal tertentu. */
    public function batasSesi(CarbonInterface $tanggal): array {
        $mulai = Carbon::parse($tanggal->toDateString() . ' ' . $this->jam_mulai);
        $selesai = Carbon::parse($tanggal->toDateString() . ' ' . $this->jam_selesai);
        if ($this->lintas_hari || $selesai->lessThanOrEqualTo($mulai)) {
            $selesai->addDay();
        }
        return [$mulai, $selesai];
    }

    /**
     * Membuat sesi praktik (Schedule) dari semua pola mingguan untuk $jumlahHari ke depan.
     * Dilewati bila: hari tidak cocok, hari libur poli dokter, sesi sudah ada, atau jam sesi sudah lewat.
     *
     * @return int jumlah sesi baru yang dibuat
     */
    public static function buatSesi(?CarbonInterface $mulaiTanggal = null, int $jumlahHari = 7): int {
        $mulaiTanggal = ($mulaiTanggal ?? today())->copy()->startOfDay();
        $dibuat = 0;

        $pola = self::with('doctor.doctorProfile')->get();

        for ($i = 0; $i < $jumlahHari; $i++) {
            $tanggal = $mulaiTanggal->copy()->addDays($i);
            $namaHari = self::HARI[$tanggal->dayOfWeek];

            foreach ($pola->where('hari', $namaHari) as $w) {
                if (!$w->doctor) {
                    continue;
                }

                $poli = $w->doctor->doctorProfile->jenis_poli ?? 'UMUM';
                if (Holiday::cekHariLibur($tanggal, $poli)) {
                    continue;
                }

                [$mulai, $selesai] = $w->batasSesi($tanggal);
                if ($selesai->isPast()) {
                    continue;
                }

                $sudahAda = Schedule::where('doctor_id', $w->doctor_id)
                    ->where('mulai_pada', $mulai)
                    ->exists();
                if ($sudahAda) {
                    continue;
                }

                Schedule::create([
                    'doctor_id' => $w->doctor_id,
                    'weekly_schedule_id' => $w->id,
                    'mulai_pada' => $mulai,
                    'selesai_pada' => $selesai,
                    'kuota' => $w->kuota,
                    'status' => 'DIBUKA',
                ]);
                $dibuat++;
            }
        }

        return $dibuat;
    }
}

<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\DoctorProfile;
use App\Models\DoctorReview;
use App\Models\WeeklySchedule;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Queue;
use App\Models\Prescription;
use App\Models\SickNote;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResepsionisController extends Controller {
    public function dashboard(Request $request) {
        Queue::tutupSesiBerakhir();
        $schedules = Schedule::with('doctor.doctorProfile')->whereDate('mulai_pada', today())->get();
        $selectedScheduleId = $request->query('schedule_id', $schedules->first()?->id);
        $queues = Queue::with('mahasiswa')
            ->when($selectedScheduleId, fn($q) => $q->where('schedule_id', $selectedScheduleId))
            ->orderBy('nomor_urut')
            ->get();

        return view('resepsionis.dashboard', compact('schedules', 'selectedScheduleId', 'queues'));
    }

    public function panggilAntrean(Schedule $schedule) {
        $next = Queue::where('schedule_id', $schedule->id)
            ->where('status', 'MENUNGGU')
            ->orderBy('nomor_urut')
            ->first();

        if (!$next) {
            return back()->with('error', 'Tidak ada antrean berstatus MENUNGGU.');
        }

        $next->update([
            'status' => 'DIPANGGIL',
            'waktu_dipanggil' => now()
        ]);

        return back()->with('success', 'Memanggil nomor antrean #' . $next->nomor_urut);
    }

    public function tandaiTidakHadir(Queue $queue) {
        if ($queue->status !== 'DIPANGGIL') {
            return back()->with('error', 'Hanya antrean yang sedang dipanggil yang bisa ditandai tidak hadir.');
        }
        $queue->update(['status' => 'TIDAK_HADIR', 'waktu_selesai' => now()]);
        return back()->with('success', 'Pasien ditandai tidak hadir.');
    }

    public function daftarWalkIn(Request $request) {
        $request->validate([
            'nim' => 'required|exists:users,nim',
            'schedule_id' => 'required|exists:schedules,id',
            'keluhan_awal' => 'required|string|max:300'
        ]);

        $mahasiswa = User::where('nim', $request->nim)->firstOrFail();

        return DB::transaction(function () use ($request, $mahasiswa) {
            $schedule = Schedule::with('doctor.doctorProfile')->lockForUpdate()->findOrFail($request->schedule_id);
            $poli = $schedule->doctor->doctorProfile->jenis_poli ?? 'UMUM';

            if ($schedule->sudahBerakhir()) {
                return back()->with('error', 'Sesi ini sudah berakhir. Pilih sesi lain.');
            }

            if (Holiday::cekHariLibur($schedule->mulai_pada, $poli)) {
                return back()->with('error', 'Jadwal jatuh pada hari libur poli.');
            }

            if (!$schedule->cekKetersediaan()) {
                return back()->with('error', 'Kuota sesi penuh atau ditutup.');
            }

            Queue::create([
                'user_id' => $mahasiswa->id,
                'schedule_id' => $schedule->id,
                'nomor_urut' => $schedule->getNomorUrutBerikutnya(),
                'sumber' => 'WALK_IN',
                'keluhan_awal' => $request->keluhan_awal,
                'status' => 'MENUNGGU',
                'waktu_daftar' => now()
            ]);

            return back()->with('success', 'Pasien walk-in berhasil didaftarkan.');
        });
    }

    public function kelolaJadwal() {
        $doctors = User::where('role', 'dokter')
            ->with(['doctorProfile', 'weeklySchedules'])
            ->orderBy('nama')
            ->get();
        $schedules = Schedule::with('doctor.doctorProfile')
            ->withCount(['queues' => fn($q) => $q->whereNotIn('status', ['DIBATALKAN'])])
            ->whereDate('mulai_pada', '>=', today()->subDays(1))
            ->orderBy('mulai_pada', 'desc')
            ->get();
        $holidays = Holiday::orderBy('tanggal', 'desc')->get();

        return view('resepsionis.jadwal', compact('doctors', 'schedules', 'holidays'));
    }

    public function storeDokter(Request $request) {
        $request->validate([
            'nama' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'jenis_poli' => 'required|in:UMUM,GIGI',
            'password' => 'nullable|string|min:6',
        ]);

        DB::transaction(function () use ($request) {
            $dokter = User::create([
                'nama' => $request->nama,
                'email' => $request->email,
                'password' => Hash::make($request->filled('password') ? $request->password : 'password123'),
                'role' => 'dokter',
            ]);

            DoctorProfile::create([
                'user_id' => $dokter->id,
                'jenis_poli' => $request->jenis_poli,
            ]);
        });

        return back()->with('success', 'Dokter baru berhasil ditambahkan (password default: password123 jika dikosongkan).');
    }

    public function updateDokter(Request $request, User $doctor) {
        abort_if($doctor->role !== 'dokter', 404);

        $request->validate([
            'nama' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email,' . $doctor->id,
            'jenis_poli' => 'required|in:UMUM,GIGI',
        ]);

        DB::transaction(function () use ($request, $doctor) {
            $doctor->update([
                'nama' => $request->nama,
                'email' => $request->email,
            ]);

            DoctorProfile::updateOrCreate(
                ['user_id' => $doctor->id],
                ['jenis_poli' => $request->jenis_poli]
            );
        });

        return back()->with('success', 'Data dokter berhasil diperbarui.');
    }

    public function destroyDokter(User $doctor) {
        abort_if($doctor->role !== 'dokter', 404);
        $doctor->delete();
        return back()->with('success', 'Dokter berhasil dihapus.');
    }

    public function storeJadwalMingguan(Request $request) {
        $request->validate([
            'doctor_id' => 'required|exists:users,id',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'kuota' => 'required|integer|min:1',
            'tanggal_sesi' => 'nullable|date'
        ]);

        $dokter = User::where('role', 'dokter')->findOrFail($request->doctor_id);
        $lintasHari = $request->boolean('lintas_hari');

        $weekly = WeeklySchedule::create([
            'doctor_id' => $dokter->id,
            'hari' => $request->hari,
            'jam_mulai' => $request->jam_mulai,
            'jam_selesai' => $request->jam_selesai,
            'lintas_hari' => $lintasHari,
            'kuota' => $request->kuota,
        ]);

        if ($request->filled('tanggal_sesi')) {
            [$mulai, $selesai] = $this->buildSessionBounds(
                $request->tanggal_sesi,
                $request->jam_mulai,
                $request->jam_selesai,
                $lintasHari
            );

            if ($this->sesiSudahAda($dokter->id, $mulai)) {
                return back()->with('success', 'Jadwal mingguan dibuat. Sesi pada tanggal itu sudah ada, jadi tidak dibuat ulang.');
            }

            Schedule::create([
                'doctor_id' => $dokter->id,
                'weekly_schedule_id' => $weekly->id,
                'mulai_pada' => $mulai,
                'selesai_pada' => $selesai,
                'kuota' => $request->kuota,
                'status' => 'DIBUKA'
            ]);
        }

        return back()->with('success', 'Jadwal mingguan berhasil dibuat.');
    }

    public function updateJadwalMingguan(Request $request, WeeklySchedule $weeklySchedule) {
        $request->validate([
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'kuota' => 'required|integer|min:1',
        ]);

        $weeklySchedule->update([
            'hari' => $request->hari,
            'jam_mulai' => $request->jam_mulai,
            'jam_selesai' => $request->jam_selesai,
            'lintas_hari' => $request->boolean('lintas_hari'),
            'kuota' => $request->kuota,
        ]);

        return back()->with('success', 'Pola jadwal mingguan berhasil diperbarui.');
    }

    public function destroyJadwalMingguan(WeeklySchedule $weeklySchedule) {
        $weeklySchedule->delete();
        return back()->with('success', 'Pola jadwal mingguan berhasil dihapus.');
    }

    public function storeSesi(Request $request) {
        $request->validate([
            'doctor_id' => 'required|exists:users,id',
            'tanggal_sesi' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'kuota' => 'required|integer|min:1',
        ]);

        $dokter = User::where('role', 'dokter')->findOrFail($request->doctor_id);
        [$mulai, $selesai] = $this->buildSessionBounds(
            $request->tanggal_sesi,
            $request->jam_mulai,
            $request->jam_selesai,
            $request->boolean('lintas_hari')
        );

        if ($this->sesiSudahAda($dokter->id, $mulai)) {
            return back()->with('error', 'Sesi dokter ini pada tanggal dan jam tersebut sudah ada.');
        }

        Schedule::create([
            'doctor_id' => $dokter->id,
            'weekly_schedule_id' => $request->weekly_schedule_id,
            'mulai_pada' => $mulai,
            'selesai_pada' => $selesai,
            'kuota' => $request->kuota,
            'status' => 'DIBUKA',
        ]);

        return back()->with('success', 'Sesi praktik baru berhasil dibuka.');
    }

    public function buatSesiOtomatis() {
        $jumlah = WeeklySchedule::buatSesi(today(), 7);

        return back()->with(
            $jumlah > 0 ? 'success' : 'error',
            $jumlah > 0
                ? $jumlah . ' sesi praktik dibuat untuk 7 hari ke depan.'
                : 'Tidak ada sesi baru. Semua sesi 7 hari ke depan sudah ada (atau jatuh di hari libur).'
        );
    }

    public function updateSesi(Request $request, Schedule $schedule) {
        $request->validate([
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i',
            'kuota' => 'required|integer|min:1',
        ]);

        $terisi = $schedule->queues()->whereNotIn('status', ['DIBATALKAN'])->count();
        if ($request->kuota < $terisi) {
            return back()->with('error', "Kuota tidak boleh kurang dari jumlah pasien terdaftar ({$terisi}).");
        }

        [$mulai, $selesai] = $this->buildSessionBounds(
            $schedule->mulai_pada->toDateString(),
            $request->jam_mulai,
            $request->jam_selesai,
            $request->boolean('lintas_hari')
        );

        $mulai = Carbon::parse($mulai);
        $selesai = Carbon::parse($selesai);
        $jamBerubah = !$mulai->equalTo($schedule->mulai_pada) || !$selesai->equalTo($schedule->selesai_pada);
        if ($jamBerubah && $terisi > 0) {
            return back()->with('error', 'Jam sesi tidak dapat diubah karena sudah ada pasien terdaftar. Ubah kuota saja atau tutup sesi.');
        }
        if ($jamBerubah && Schedule::where('doctor_id', $schedule->doctor_id)->where('id', '!=', $schedule->id)
                ->where('mulai_pada', '<', $selesai)->where('selesai_pada', '>', $mulai)->exists()) {
            return back()->with('error', 'Jam sesi bentrok dengan sesi lain dokter ini.');
        }

        $schedule->update(['mulai_pada' => $mulai, 'selesai_pada' => $selesai, 'kuota' => $request->kuota]);
        return back()->with('success', 'Sesi praktik diperbarui.');
    }

    public function toggleSesi(Schedule $schedule) {
        $newStatus = $schedule->status === 'DIBUKA' ? 'DITUTUP' : 'DIBUKA';
        $schedule->update(['status' => $newStatus]);
        return back()->with('success', 'Status sesi diubah menjadi ' . $newStatus . '.');
    }

    public function destroySesi(Schedule $schedule) {
        if ($schedule->queues()->exists()) {
            return back()->with('error', 'Sesi tidak dapat dihapus karena sudah memiliki antrean. Gunakan tombol Tutup Sesi.');
        }
        $schedule->delete();
        return back()->with('success', 'Sesi praktik berhasil dihapus.');
    }

    public function storeHoliday(Request $request) {
        $request->validate([
            'tanggal' => 'required|date',
            'jenis_poli' => 'required|in:UMUM,GIGI',
            'keterangan' => 'required|string|max:200'
        ]);
        Holiday::create($request->only('tanggal', 'jenis_poli', 'keterangan'));
        return back()->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function updateHoliday(Request $request, Holiday $holiday) {
        $request->validate([
            'tanggal' => 'required|date',
            'jenis_poli' => 'required|in:UMUM,GIGI',
            'keterangan' => 'required|string|max:200'
        ]);
        $holiday->update($request->only('tanggal', 'jenis_poli', 'keterangan'));
        return back()->with('success', 'Hari libur berhasil diperbarui.');
    }

    public function destroyHoliday(Holiday $holiday) {
        $holiday->delete();
        return back()->with('success', 'Hari libur berhasil dihapus.');
    }

    public function resepDanSKS() {
        $prescriptions = Prescription::with('medicalRecord.queue.mahasiswa', 'medicalRecord.queue.schedule.doctor')
            ->whereIn('status', ['DRAF', 'REVISI'])
            ->latest()
            ->get();
        $sickNotes = SickNote::with('medicalRecord.queue.mahasiswa', 'medicalRecord.queue.schedule.doctor')
            ->where('status', 'DISETUJUI')
            ->latest()
            ->get();

        return view('resepsionis.resep_sks', compact('prescriptions', 'sickNotes'));
    }

    public function konfirmasiResep(Prescription $prescription) {
        if ($prescription->status !== 'DRAF') {
            return back()->with('error', $prescription->status === 'REVISI'
                ? 'Resep sedang direvisi dokter. Tunggu dokter mengirim ulang.'
                : 'Resep ini sudah dikonfirmasi.');
        }

        $prescription->update([
            'status' => 'DIKONFIRMASI',
            'catatan_revisi' => null,
            'status_tampil' => true,
        ]);
        return back()->with('success', 'Resep dikonfirmasi.');
    }

    public function mintaRevisiResep(Request $request, Prescription $prescription) {
        $request->validate([
            'catatan_revisi' => 'required|string|max:300',
        ]);

        $prescription->update([
            'status' => 'REVISI',
            'catatan_revisi' => $request->catatan_revisi,
            'status_tampil' => false,
        ]);

        return back()->with('success', 'Permintaan revisi resep dikirim ke dokter.');
    }

    public function terbitkanSKS(SickNote $sickNote) {
        if ($sickNote->status !== 'DISETUJUI') {
            return back()->with('error', 'SKS belum disetujui dokter.');
        }

        $sickNote->update([
            'status' => 'DITERBITKAN',
            'tanggal_terbit' => now()->toDateString(),
            'nomor_surat' => SickNote::generateNomorSurat()
        ]);

        return back()->with('success', 'SKS diterbitkan dengan nomor ' . $sickNote->nomor_surat);
    }

    public function daftarUlasan() {
        $reviews = DoctorReview::with(['queue.mahasiswa', 'queue.schedule.doctor.doctorProfile'])
            ->latest()
            ->get();

        return view('resepsionis.ulasan', compact('reviews'));
    }

    public function toggleUlasan(DoctorReview $review) {
        $review->update(['status_tampil' => !$review->status_tampil]);
        return back()->with('success', $review->status_tampil ? 'Ulasan ditampilkan ke publik.' : 'Ulasan disembunyikan.');
    }

    private function sesiSudahAda(int $doctorId, string $mulai): bool {
        return Schedule::where('doctor_id', $doctorId)->where('mulai_pada', $mulai)->exists();
    }

    private function buildSessionBounds(string $tanggal, string $jamMulai, string $jamSelesai, bool $lintasHari): array {
        $mulai = Carbon::parse($tanggal . ' ' . $jamMulai);
        $selesai = Carbon::parse($tanggal . ' ' . $jamSelesai);
        if ($lintasHari || $selesai->lessThanOrEqualTo($mulai)) {
            $selesai->addDay();
        }
        return [$mulai->format('Y-m-d H:i:s'), $selesai->format('Y-m-d H:i:s')];
    }
}

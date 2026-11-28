<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\DoctorProfile;
use App\Models\WeeklySchedule;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Queue;
use App\Models\Prescription;
use App\Models\SickNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ResepsionisController extends Controller {
    public function dashboard(Request $request) {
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
            'keluhan_awal' => 'required|string'
        ]);

        $mahasiswa = User::where('nim', $request->nim)->firstOrFail();
        $schedule = Schedule::findOrFail($request->schedule_id);

        if (!$schedule->cekKetersediaan()) {
            return back()->with('error', 'Kuota sesi penuh.');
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
    }

    public function kelolaJadwal() {
        $doctors = User::where('role', 'dokter')->with(['doctorProfile', 'weeklySchedules'])->get();
        $holidays = Holiday::latest()->get();
        return view('resepsionis.jadwal', compact('doctors', 'holidays'));
    }

    public function storeJadwalMingguan(Request $request) {
        $request->validate([
            'doctor_id' => 'required|exists:users,id',
            'hari' => 'required|string',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'kuota' => 'required|integer|min:1',
            'tanggal_sesi' => 'required|date'
        ]);

        $weekly = WeeklySchedule::create([
            'doctor_id' => $request->doctor_id,
            'hari' => $request->hari,
            'jam_mulai' => $request->jam_mulai,
            'jam_selesai' => $request->jam_selesai,
            'lintas_hari' => $request->boolean('lintas_hari'),
            'kuota' => $request->kuota,
        ]);

        // Otomatis buka sesi praktik pada tanggal yang dipilih
        Schedule::create([
            'doctor_id' => $request->doctor_id,
            'weekly_schedule_id' => $weekly->id,
            'mulai_pada' => $request->tanggal_sesi . ' ' . $request->jam_mulai,
            'selesai_pada' => $request->tanggal_sesi . ' ' . $request->jam_selesai,
            'kuota' => $request->kuota,
            'status' => 'DIBUKA'
        ]);

        return back()->with('success', 'Jadwal mingguan & sesi harian berhasil dibuat.');
    }

    public function storeHoliday(Request $request) {
        $request->validate([
            'tanggal' => 'required|date',
            'jenis_poli' => 'required|in:UMUM,GIGI',
            'keterangan' => 'required|string'
        ]);
        Holiday::create($request->only('tanggal', 'jenis_poli', 'keterangan'));
        return back()->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function resepDanSKS() {
        $prescriptions = Prescription::with('medicalRecord.queue.mahasiswa', 'medicalRecord.queue.schedule.doctor')
            ->whereIn('status', ['DRAF', 'REVISI'])
            ->get();
        $sickNotes = SickNote::with('medicalRecord.queue.mahasiswa', 'medicalRecord.queue.schedule.doctor')
            ->where('status', 'DISETUJUI')
            ->get();

        return view('resepsionis.resep_sks', compact('prescriptions', 'sickNotes'));
    }

    public function konfirmasiResep(Prescription $prescription) {
        $prescription->update(['status' => 'DIKONFIRMASI', 'status_tampil' => true]);
        return back()->with('success', 'Resep dikonfirmasi.');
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
}

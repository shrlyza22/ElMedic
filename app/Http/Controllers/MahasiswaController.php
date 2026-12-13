<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Schedule;
use App\Models\Queue;
use App\Models\Holiday;
use App\Models\DoctorReview;
use App\Models\SickNote;
use App\Models\MedicalRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Barryvdh\DomPDF\Facade\Pdf;

class MahasiswaController extends Controller {
    public function dashboard() {
        $user = Auth::user();
        Queue::tutupSesiBerakhir();
        $activeQueue = Queue::with(['schedule.doctor.doctorProfile'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['MENUNGGU', 'DIPANGGIL', 'DIPERIKSA'])
            ->latest()
            ->first();

        $estimasi = $activeQueue ? $activeQueue->hitungEstimasi() : 0;
        $schedules = Schedule::with(['doctor.doctorProfile'])
            ->whereDate('mulai_pada', today())
            ->where('status', 'DIBUKA')
            ->belumBerakhir()
            ->orderBy('mulai_pada')
            ->get();

        return view('mahasiswa.dashboard', compact('user', 'activeQueue', 'estimasi', 'schedules'));
    }

    public function daftarDokter(Request $request) {
        $poli = $request->query('poli');
        $doctors = User::where('role', 'dokter')
            ->with([
                'doctorProfile',
                'weeklySchedules',
                'schedules' => function ($q) {
                    $q->belumBerakhir()->where('status', 'DIBUKA')->orderBy('mulai_pada');
                },
            ])
            ->when($poli, function ($q) use ($poli) {
                $q->whereHas('doctorProfile', fn($sq) => $sq->where('jenis_poli', $poli));
            })
            ->get();

        $reviewsByDoctor = DoctorReview::with('queue.mahasiswa')
            ->where('status_tampil', true)
            ->whereHas('queue.schedule', fn($q) => $q->whereIn('doctor_id', $doctors->pluck('id')))
            ->latest()
            ->get()
            ->groupBy(fn($rev) => $rev->queue->schedule->doctor_id);

        return view('mahasiswa.dokter', compact('doctors', 'poli', 'reviewsByDoctor'));
    }

    public function batalkanAntrean(Queue $queue) {
        Gate::authorize('cancel', $queue);

        if ($queue->status !== 'MENUNGGU') {
            return back()->with('error', 'Hanya antrean berstatus MENUNGGU yang dapat dibatalkan.');
        }

        $queue->update([
            'status' => 'DIBATALKAN',
            'waktu_selesai' => now(),
        ]);

        return back()->with('success', 'Antrean berhasil dibatalkan.');
    }

    public function pesanAntrean(Request $request) {
        $user = Auth::user();
        if (!$user->nim || !$user->prodi) {
            return back()->with('error', 'Harap lengkapi NIM dan Program Studi terlebih dahulu.');
        }

        $request->validate([
            'schedule_id' => 'required|exists:schedules,id',
            'keluhan_awal' => 'required|string|max:300'
        ]);

        // Cek antrean aktif hari ini
        Queue::tutupSesiBerakhir();
        $hasActive = Queue::where('user_id', $user->id)
            ->whereDate('waktu_daftar', today())
            ->whereIn('status', ['MENUNGGU', 'DIPANGGIL', 'DIPERIKSA'])
            ->exists();

        if ($hasActive) {
            return back()->with('error', 'Anda masih memiliki antrean aktif hari ini.');
        }

        return DB::transaction(function () use ($request, $user) {
            $schedule = Schedule::with('doctor.doctorProfile')->lockForUpdate()->findOrFail($request->schedule_id);
            $poli = $schedule->doctor->doctorProfile->jenis_poli ?? 'UMUM';

            if ($schedule->sudahBerakhir()) {
                return back()->with('error', 'Sesi ini sudah berakhir. Pilih sesi lain.');
            }

            if (Holiday::cekHariLibur($schedule->mulai_pada, $poli)) {
                return back()->with('error', 'Jadwal jatuh pada hari libur poli.');
            }

            if (!$schedule->cekKetersediaan()) {
                return back()->with('error', 'Kuota sesi sudah penuh atau ditutup.');
            }

            Queue::create([
                'user_id' => $user->id,
                'schedule_id' => $schedule->id,
                'nomor_urut' => $schedule->getNomorUrutBerikutnya(),
                'sumber' => 'ONLINE',
                'keluhan_awal' => $request->keluhan_awal,
                'status' => 'MENUNGGU',
                'waktu_daftar' => now(),
            ]);

            return redirect()->route('mahasiswa.dashboard')->with('success', 'Nomor antrean berhasil dipesan!');
        });
    }

    public function riwayat() {
        $riwayat = Queue::with(['schedule.doctor.doctorProfile', 'medicalRecord.prescriptions', 'medicalRecord.sickNote', 'review'])
            ->where('user_id', Auth::id())
            ->where('status', 'SELESAI')
            ->latest()
            ->get();

        return view('mahasiswa.riwayat', compact('riwayat'));
    }

    public function beriUlasan(Request $request, Queue $queue) {
        Gate::authorize('review', $queue);

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'komentar' => 'nullable|string|max:500'
        ]);

        $review = DoctorReview::firstOrNew(['queue_id' => $queue->id]);
        $baru = !$review->exists;
        $review->fill(['rating' => $request->rating, 'komentar' => $request->komentar]);
        // Ulasan yang disembunyikan resepsionis tetap tersembunyi walau diedit
        if ($baru) {
            $review->status_tampil = true;
        }
        $review->save();

        return back()->with('success', $baru ? 'Terima kasih atas ulasan Anda!' : 'Ulasan berhasil diperbarui.');
    }

    public function hapusUlasan(Queue $queue) {
        Gate::authorize('review', $queue);
        $queue->review()->delete();
        return back()->with('success', 'Ulasan dihapus.');
    }

    public function unduhSKS(SickNote $sickNote) {
        Gate::authorize('download', $sickNote);
        $sickNote->load('medicalRecord.queue.mahasiswa', 'medicalRecord.queue.schedule.doctor');

        $pdf = Pdf::loadView('pdf.sks', compact('sickNote'));
        return $pdf->download(str_replace('/', '_', $sickNote->nomor_surat) . '.pdf');
    }

    public function unduhResep(MedicalRecord $medicalRecord) {
        Gate::authorize('downloadPrescription', $medicalRecord);
        $medicalRecord->load('queue.mahasiswa', 'queue.schedule.doctor.doctorProfile');
        $resep = $medicalRecord->prescriptions()->where('status_tampil', true)->orderBy('id')->get();

        $pdf = Pdf::loadView('pdf.resep', ['record' => $medicalRecord, 'resep' => $resep]);
        return $pdf->download('Resep_' . $medicalRecord->queue->waktu_daftar->format('Ymd') . '_' . $medicalRecord->id . '.pdf');
    }
}

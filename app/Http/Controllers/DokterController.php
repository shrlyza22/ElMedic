<?php
namespace App\Http\Controllers;

use App\Models\Queue;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\SickNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DokterController extends Controller {
    public function dashboard() {
        $queues = Queue::with(['mahasiswa', 'schedule'])
            ->whereHas('schedule', fn($q) => $q->where('doctor_id', Auth::id())->whereDate('mulai_pada', today()))
            ->orderBy('nomor_urut')
            ->get();

        $revisiCount = Prescription::where('status', 'REVISI')
            ->whereHas('medicalRecord.queue.schedule', fn($q) => $q->where('doctor_id', Auth::id()))
            ->count();

        return view('dokter.dashboard', compact('queues', 'revisiCount'));
    }

    public function mulaiPeriksa(Queue $queue) {
        $this->ensureOwnsQueue($queue);

        if (!in_array($queue->status, ['DIPANGGIL', 'DIPERIKSA'])) {
            return back()->with('error', 'Pasien harus dipanggil resepsionis terlebih dahulu.');
        }

        if ($queue->status === 'DIPANGGIL') {
            $queue->update([
                'status' => 'DIPERIKSA',
                'waktu_mulai_periksa' => now()
            ]);
        }

        $record = MedicalRecord::firstOrCreate(
            ['queue_id' => $queue->id],
            ['keluhan' => $queue->keluhan_awal, 'diagnosis' => '', 'tindakan' => '']
        );

        return view('dokter.periksa', compact('queue', 'record'));
    }

    public function simpanPemeriksaan(Request $request, Queue $queue) {
        $this->ensureOwnsQueue($queue);

        if (!in_array($queue->status, ['DIPANGGIL', 'DIPERIKSA'])) {
            return back()->with('error', 'Status antrean tidak valid untuk disimpan.');
        }

        $request->validate([
            'keluhan' => 'required|string',
            'diagnosis' => 'required|string',
            'tindakan' => 'required|string',
            'obat' => 'nullable|array',
            'obat.*.nama_obat' => 'nullable|string|max:150',
            'obat.*.dosis' => 'nullable|string|max:100',
            'obat.*.aturan_pakai' => 'nullable|string|max:200',
            'nama_obat' => 'nullable|string|max:150',
            'dosis' => 'nullable|string|max:100',
            'aturan_pakai' => 'nullable|string|max:200',
            'jumlah_hari_sks' => 'nullable|integer|min:1|max:7',
            'tanggal_mulai_sks' => 'nullable|date'
        ]);

        DB::transaction(function () use ($request, $queue) {
            $record = MedicalRecord::updateOrCreate(
                ['queue_id' => $queue->id],
                [
                    'keluhan' => $request->keluhan,
                    'diagnosis' => $request->diagnosis,
                    'tindakan' => $request->tindakan,
                ]
            );

            $daftarObat = $request->input('obat', []);
            if (empty($daftarObat) && $request->filled('nama_obat')) {
                $daftarObat = [[
                    'nama_obat' => $request->nama_obat,
                    'dosis' => $request->dosis,
                    'aturan_pakai' => $request->aturan_pakai,
                ]];
            }

            foreach ($daftarObat as $item) {
                if (!empty(trim((string) ($item['nama_obat'] ?? '')))) {
                    Prescription::create([
                        'medical_record_id' => $record->id,
                        'nama_obat' => trim($item['nama_obat']),
                        'dosis' => trim((string) ($item['dosis'] ?? '')) ?: '-',
                        'aturan_pakai' => trim((string) ($item['aturan_pakai'] ?? '')) ?: '-',
                        'status' => 'DRAF',
                        'status_tampil' => false,
                    ]);
                }
            }

            if ($request->filled('jumlah_hari_sks') && $request->filled('tanggal_mulai_sks')) {
                $mulai = Carbon::parse($request->tanggal_mulai_sks);
                $selesai = $mulai->copy()->addDays((int) $request->jumlah_hari_sks - 1);

                SickNote::updateOrCreate(
                    ['medical_record_id' => $record->id],
                    [
                        'jumlah_hari' => $request->jumlah_hari_sks,
                        'tanggal_mulai' => $mulai->toDateString(),
                        'tanggal_selesai' => $selesai->toDateString(),
                        'status' => 'DISETUJUI'
                    ]
                );
            }

            $queue->update([
                'status' => 'SELESAI',
                'waktu_mulai_periksa' => $queue->waktu_mulai_periksa ?? now(),
                'waktu_selesai_periksa' => now(),
                'waktu_selesai' => now()
            ]);
        });

        return redirect()->route('dokter.dashboard')->with('success', 'Pemeriksaan selesai disimpan!');
    }

    public function riwayat() {
        $riwayat = Queue::with([
                'mahasiswa',
                'schedule',
                'medicalRecord.prescriptions',
                'medicalRecord.sickNote',
            ])
            ->whereHas('schedule', fn($q) => $q->where('doctor_id', Auth::id()))
            ->where('status', 'SELESAI')
            ->whereHas('medicalRecord')
            ->latest('waktu_selesai')
            ->get();

        return view('dokter.riwayat', compact('riwayat'));
    }

    public function updateRekamMedis(Request $request, MedicalRecord $medicalRecord) {
        $this->ensureOwnsQueue($medicalRecord->queue);

        $request->validate([
            'keluhan' => 'required|string',
            'diagnosis' => 'required|string',
            'tindakan' => 'required|string',
        ]);

        $medicalRecord->update($request->only('keluhan', 'diagnosis', 'tindakan'));
        return back()->with('success', 'Rekam medis & diagnosis berhasil diperbarui.');
    }

    public function updateResep(Request $request, Prescription $prescription) {
        $this->ensureOwnsQueue($prescription->medicalRecord->queue);

        if ($prescription->status === 'DIKONFIRMASI') {
            return back()->with('error', 'Resep yang sudah dikonfirmasi resepsionis tidak dapat diubah.');
        }

        $request->validate([
            'nama_obat' => 'required|string|max:150',
            'dosis' => 'required|string|max:100',
            'aturan_pakai' => 'required|string|max:200',
        ]);

        $prescription->update([
            'nama_obat' => $request->nama_obat,
            'dosis' => $request->dosis,
            'aturan_pakai' => $request->aturan_pakai,
            'status' => 'DRAF',
            'catatan_revisi' => null,
            'status_tampil' => false,
        ]);

        return back()->with('success', 'Resep berhasil direvisi dan dikirim ulang untuk konfirmasi resepsionis.');
    }

    public function destroyResep(Prescription $prescription) {
        $this->ensureOwnsQueue($prescription->medicalRecord->queue);

        if ($prescription->status === 'DIKONFIRMASI') {
            return back()->with('error', 'Resep yang sudah dikonfirmasi tidak dapat dihapus.');
        }

        $prescription->delete();
        return back()->with('success', 'Draf resep berhasil dihapus.');
    }

    private function ensureOwnsQueue(Queue $queue): void {
        $queue->loadMissing('schedule');
        abort_if($queue->schedule->doctor_id !== Auth::id(), 403, 'Anda tidak berwenang mengakses antrean dokter lain.');
    }
}

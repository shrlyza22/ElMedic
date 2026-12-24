<?php
namespace App\Http\Controllers;

use App\Models\Queue;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\SickNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;

class DokterController extends Controller {
    public function dashboard() {
        Queue::tutupSesiBerakhir();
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
        Gate::authorize('examine', $queue);

        if (!in_array($queue->status, ['DIPANGGIL', 'DIPERIKSA'])) {
            return back()->with('error', __('Pasien harus dipanggil resepsionis terlebih dahulu.'));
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
        Gate::authorize('examine', $queue);

        if (!in_array($queue->status, ['DIPANGGIL', 'DIPERIKSA'])) {
            return back()->with('error', __('Status antrean tidak valid untuk disimpan.'));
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

            // SKS diajukan cukup dengan mengisi jumlah hari; tanggal mulai default hari ini
            if ($request->filled('jumlah_hari_sks')) {
                $this->setujuiSKS($record, (int) $request->jumlah_hari_sks, $request->tanggal_mulai_sks);
            }

            $queue->update([
                'status' => 'SELESAI',
                'waktu_mulai_periksa' => $queue->waktu_mulai_periksa ?? now(),
                'waktu_selesai_periksa' => now(),
                'waktu_selesai' => now()
            ]);
        });

        return redirect()->route('dokter.dashboard')->with('success', __('Pemeriksaan selesai disimpan!'));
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
        Gate::authorize('update', $medicalRecord);

        $request->validate([
            'keluhan' => 'required|string',
            'diagnosis' => 'required|string',
            'tindakan' => 'required|string',
        ]);

        $medicalRecord->update($request->only('keluhan', 'diagnosis', 'tindakan'));
        return back()->with('success', __('Rekam medis & diagnosis berhasil diperbarui.'));
    }

    public function updateResep(Request $request, Prescription $prescription) {
        Gate::authorize('update', $prescription);

        if ($prescription->status === 'DIKONFIRMASI') {
            return back()->with('error', __('Resep yang sudah dikonfirmasi resepsionis tidak dapat diubah.'));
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

        return back()->with('success', __('Resep berhasil direvisi dan dikirim ulang untuk konfirmasi resepsionis.'));
    }

    /** Mengajukan / mengubah SKS setelah pemeriksaan selesai (misalnya dokter lupa mengisinya). */
    public function ajukanSKS(Request $request, MedicalRecord $medicalRecord) {
        Gate::authorize('update', $medicalRecord);

        if ($medicalRecord->sickNote?->status === 'DITERBITKAN') {
            return back()->with('error', __('SKS sudah diterbitkan dan tidak dapat diubah.'));
        }

        $request->validate([
            'jumlah_hari_sks' => 'required|integer|min:1|max:7',
            'tanggal_mulai_sks' => 'nullable|date',
        ], [
            'jumlah_hari_sks.required' => __('Isi jumlah hari istirahat untuk SKS.'),
        ]);

        $this->setujuiSKS($medicalRecord, (int) $request->jumlah_hari_sks, $request->tanggal_mulai_sks);

        return back()->with('success', __('SKS disetujui dan dikirim ke resepsionis untuk diterbitkan.'));
    }

    /** Menambah obat ke resep setelah pemeriksaan selesai. */
    public function storeResep(Request $request, MedicalRecord $medicalRecord) {
        Gate::authorize('update', $medicalRecord);

        $request->validate([
            'nama_obat' => 'required|string|max:150',
            'dosis' => 'required|string|max:100',
            'aturan_pakai' => 'required|string|max:200',
        ]);

        $medicalRecord->prescriptions()->create([
            'nama_obat' => $request->nama_obat,
            'dosis' => $request->dosis,
            'aturan_pakai' => $request->aturan_pakai,
            'status' => 'DRAF',
            'status_tampil' => false,
        ]);

        return back()->with('success', __('Obat ditambahkan dan dikirim ke resepsionis untuk dikonfirmasi.'));
    }

    /** Membatalkan SKS yang belum diterbitkan. */
    public function batalkanSKS(MedicalRecord $medicalRecord) {
        Gate::authorize('update', $medicalRecord);

        $sks = $medicalRecord->sickNote;
        if (!$sks) {
            return back()->with('error', __('Kunjungan ini tidak memiliki SKS.'));
        }
        if ($sks->status === 'DITERBITKAN') {
            return back()->with('error', __('SKS sudah diterbitkan dan tidak dapat dibatalkan.'));
        }

        $sks->delete();
        return back()->with('success', __('Pengajuan SKS dibatalkan.'));
    }

    public function destroyResep(Prescription $prescription) {
        Gate::authorize('delete', $prescription);

        if ($prescription->status === 'DIKONFIRMASI') {
            return back()->with('error', __('Resep yang sudah dikonfirmasi tidak dapat dihapus.'));
        }

        $prescription->delete();
        return back()->with('success', __('Draf resep berhasil dihapus.'));
    }

    private function setujuiSKS(MedicalRecord $record, int $jumlahHari, ?string $tanggalMulai): void {
        $mulai = $tanggalMulai ? Carbon::parse($tanggalMulai) : today();

        SickNote::updateOrCreate(
            ['medical_record_id' => $record->id],
            [
                'jumlah_hari' => $jumlahHari,
                'tanggal_mulai' => $mulai->toDateString(),
                'tanggal_selesai' => $mulai->copy()->addDays($jumlahHari - 1)->toDateString(),
                'status' => 'DISETUJUI',
            ]
        );
    }
}

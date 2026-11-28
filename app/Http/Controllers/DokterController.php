<?php
namespace App\Http\Controllers;

use App\Models\Queue;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\SickNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DokterController extends Controller {
    public function dashboard() {
        $queues = Queue::with(['mahasiswa', 'schedule'])
            ->whereHas('schedule', fn($q) => $q->where('doctor_id', Auth::id())->whereDate('mulai_pada', today()))
            ->orderBy('nomor_urut')
            ->get();

        return view('dokter.dashboard', compact('queues'));
    }

    public function mulaiPeriksa(Queue $queue) {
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
        $request->validate([
            'keluhan' => 'required|string',
            'diagnosis' => 'required|string',
            'tindakan' => 'required|string',
            'nama_obat' => 'nullable|string',
            'dosis' => 'nullable|string',
            'aturan_pakai' => 'nullable|string',
            'jumlah_hari_sks' => 'nullable|integer|min:1|max:7',
            'tanggal_mulai_sks' => 'nullable|date'
        ]);

        $record = MedicalRecord::updateOrCreate(
            ['queue_id' => $queue->id],
            [
                'keluhan' => $request->keluhan,
                'diagnosis' => $request->diagnosis,
                'tindakan' => $request->tindakan,
            ]
        );

        if ($request->filled('nama_obat')) {
            Prescription::create([
                'medical_record_id' => $record->id,
                'nama_obat' => $request->nama_obat,
                'dosis' => $request->dosis ?? '-',
                'aturan_pakai' => $request->aturan_pakai ?? '-',
                'status' => 'DRAF',
                'status_tampil' => false
            ]);
        }

        if ($request->filled('jumlah_hari_sks') && $request->filled('tanggal_mulai_sks')) {
            $mulai = Carbon::parse($request->tanggal_mulai_sks);
            $selesai = $mulai->copy()->addDays((int)$request->jumlah_hari_sks - 1);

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
            'waktu_selesai_periksa' => now(),
            'waktu_selesai' => now()
        ]);

        return redirect()->route('dokter.dashboard')->with('success', 'Pemeriksaan selesai disimpan!');
    }
}

@extends('layouts.app')
@section('title', 'Pemeriksaan Medis')
@section('content')
<div class="page-head">
    <div>
        <h1>Pemeriksaan Medis</h1>
        <p>Isi hasil pemeriksaan, resep (bisa lebih dari 1 obat), dan SKS bila diperlukan.</p>
    </div>
    <a href="{{ route('dokter.dashboard') }}" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="row g-4">
    <div class="col-lg-4 order-lg-2">
        <div class="card" style="position:sticky;top:90px">
            <div class="card-body-lite">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="em-avatar lg">{{ strtoupper(mb_substr($queue->mahasiswa->nama, 0, 1)) }}</span>
                    <div class="lh-sm">
                        <div class="fw-bold">{{ $queue->mahasiswa->nama }}</div>
                        <small class="text-muted">{{ $queue->mahasiswa->nim }}</small>
                    </div>
                </div>
                <div class="info-row"><span>No. Antrean</span><span class="queue-no">#{{ str_pad($queue->nomor_urut, 3, '0', STR_PAD_LEFT) }}</span></div>
                <div class="info-row"><span>Prodi</span><span>{{ $queue->mahasiswa->prodi ?? '-' }}</span></div>
                <div class="info-row"><span>Sumber</span><span>{{ $queue->sumber === 'WALK_IN' ? 'Walk-in' : 'Online' }}</span></div>
                <div class="info-row"><span>Status</span><span>@include('partials.status', ['status' => $queue->status])</span></div>
                <div class="mt-3 p-3 rounded-3" style="background:var(--em-bg)">
                    <div class="section-label mb-1">Keluhan awal</div>
                    <div>{{ $queue->keluhan_awal }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8 order-lg-1">
        <form action="{{ route('dokter.periksa.simpan', $queue->id) }}" method="POST">
            @csrf
            <div class="card mb-4">
                <div class="card-header-lite"><h6><i class="bi bi-journal-medical text-danger"></i> Hasil Pemeriksaan</h6></div>
                <div class="card-body-lite">
                    <div class="mb-3">
                        <label class="form-label">Keluhan</label>
                        <textarea name="keluhan" class="form-control" rows="2" required>{{ old('keluhan', $record->keluhan) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Diagnosis</label>
                        <input type="text" name="diagnosis" value="{{ old('diagnosis', $record->diagnosis) }}" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label">Tindakan</label>
                        <textarea name="tindakan" class="form-control" rows="3" required>{{ old('tindakan', $record->tindakan) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header-lite">
                    <h6><i class="bi bi-capsule-pill text-danger"></i> Draf Resep Obat</h6>
                    <button type="button" class="btn btn-sm btn-soft" id="tambah-obat-btn"><i class="bi bi-plus-lg"></i> Tambah Obat</button>
                </div>
                <div class="card-body-lite">
                    <div id="daftar-obat" class="d-flex flex-column gap-2">
                        <div class="row g-2 align-items-end obat-row">
                            <div class="col-md-4"><label class="form-label">Nama Obat</label><input type="text" name="obat[0][nama_obat]" class="form-control" placeholder="Paracetamol"></div>
                            <div class="col-md-3"><label class="form-label">Dosis</label><input type="text" name="obat[0][dosis]" class="form-control" placeholder="500mg"></div>
                            <div class="col-md-4"><label class="form-label">Aturan Pakai</label><input type="text" name="obat[0][aturan_pakai]" class="form-control" placeholder="3x1 sesudah makan"></div>
                            <div class="col-md-1"><button type="button" class="btn btn-ghost text-danger w-100 hapus-obat-btn" title="Hapus" disabled><i class="bi bi-trash"></i></button></div>
                        </div>
                    </div>
                    <div class="form-text mt-2">Kosongkan jika pasien tidak memerlukan obat. Resep akan diverifikasi resepsionis sebelum tampil di riwayat pasien.</div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header-lite"><h6><i class="bi bi-file-earmark-text text-danger"></i> Surat Keterangan Sakit (SKS)</h6><span class="tag">Opsional</span></div>
                <div class="card-body-lite">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Jumlah Hari (1–7)</label><input type="number" name="jumlah_hari_sks" min="1" max="7" value="{{ old('jumlah_hari_sks') }}" class="form-control" placeholder="2"></div>
                        <div class="col-md-6"><label class="form-label">Tanggal Mulai</label><input type="date" name="tanggal_mulai_sks" value="{{ old('tanggal_mulai_sks') }}" class="form-control"></div>
                    </div>
                    <div class="form-text mt-2">Isi kedua kolom untuk mengajukan SKS. Kosongkan jika pasien tidak memerlukan.</div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('dokter.dashboard') }}" class="btn btn-ghost">Batal</a>
                <button class="btn btn-telkom btn-lg"><i class="bi bi-check2-circle"></i> Simpan & Selesaikan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
(() => {
    const container = document.getElementById('daftar-obat');
    const addBtn = document.getElementById('tambah-obat-btn');
    let index = 1;

    const syncButtons = () => {
        const rows = container.querySelectorAll('.obat-row');
        rows.forEach((row) => {
            row.querySelector('.hapus-obat-btn').disabled = rows.length === 1;
        });
    };

    addBtn.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'row g-2 align-items-end obat-row';
        row.innerHTML = `
            <div class="col-md-4"><input type="text" name="obat[${index}][nama_obat]" class="form-control" placeholder="Nama obat"></div>
            <div class="col-md-3"><input type="text" name="obat[${index}][dosis]" class="form-control" placeholder="Dosis"></div>
            <div class="col-md-4"><input type="text" name="obat[${index}][aturan_pakai]" class="form-control" placeholder="Aturan pakai"></div>
            <div class="col-md-1"><button type="button" class="btn btn-ghost text-danger w-100 hapus-obat-btn" title="Hapus"><i class="bi bi-trash"></i></button></div>
        `;
        container.appendChild(row);
        index++;
        syncButtons();
    });

    container.addEventListener('click', (e) => {
        const btn = e.target.closest('.hapus-obat-btn');
        if (btn && !btn.disabled) {
            btn.closest('.obat-row').remove();
            syncButtons();
        }
    });
})();
</script>
@endsection

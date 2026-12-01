@extends('layouts.app')
@section('title', 'Riwayat & Revisi')
@section('content')
<div class="page-head">
    <div>
        <h1>Riwayat Pemeriksaan & Revisi</h1>
        <p>Ubah diagnosis/tindakan atau revisi draf resep yang diminta resepsionis.</p>
    </div>
    <a href="{{ route('dokter.dashboard') }}" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

@forelse($riwayat as $q)
@php $rec = $q->medicalRecord; @endphp
<div class="card mb-4">
    <div class="card-header-lite">
        <div>
            <h6>{{ $q->mahasiswa->nama }} <small class="text-muted fw-normal">({{ $q->mahasiswa->nim ?? '-' }})</small></h6>
            <small class="text-muted"><i class="bi bi-calendar3"></i> {{ ($q->waktu_selesai ?? $q->waktu_daftar)->translatedFormat('d M Y, H:i') }} · Antrean #{{ str_pad($q->nomor_urut, 3, '0', STR_PAD_LEFT) }}</small>
        </div>
        @if($rec->sickNote)
            @include('partials.status', ['status' => $rec->sickNote->status])
        @endif
    </div>
    <div class="card-body-lite">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="section-label mb-2">Rekam Medis (Ubah Diagnosis / Tindakan)</div>
                <form action="{{ route('dokter.rekam_medis.update', $rec->id) }}" method="POST" class="d-flex flex-column gap-2">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="form-label small mb-1">Keluhan</label>
                        <textarea name="keluhan" rows="2" class="form-control form-control-sm" required>{{ $rec->keluhan }}</textarea>
                    </div>
                    <div>
                        <label class="form-label small mb-1">Diagnosis</label>
                        <input type="text" name="diagnosis" value="{{ $rec->diagnosis }}" class="form-control form-control-sm" required>
                    </div>
                    <div>
                        <label class="form-label small mb-1">Tindakan</label>
                        <textarea name="tindakan" rows="2" class="form-control form-control-sm" required>{{ $rec->tindakan }}</textarea>
                    </div>
                    <div>
                        <button class="btn btn-sm btn-soft"><i class="bi bi-save"></i> Simpan Perubahan Rekam Medis</button>
                    </div>
                </form>
            </div>

            <div class="col-lg-7">
                <div class="section-label mb-2">Daftar Resep Obat</div>
                @forelse($rec->prescriptions as $rx)
                    <div class="p-3 rounded-3 mb-2 border {{ $rx->status === 'REVISI' ? 'border-danger bg-danger-subtle' : '' }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>{{ $rx->nama_obat }}</strong>
                            @include('partials.status', ['status' => $rx->status])
                        </div>
                        @if($rx->catatan_revisi)
                            <div class="small text-danger mb-2"><i class="bi bi-exclamation-triangle-fill"></i> Catatan resepsionis: {{ $rx->catatan_revisi }}</div>
                        @endif

                        @if($rx->status !== 'DIKONFIRMASI')
                            <form action="{{ route('dokter.resep.update', $rx->id) }}" method="POST" class="row g-2 align-items-end">
                                @csrf
                                @method('PUT')
                                <div class="col-md-4"><input type="text" name="nama_obat" value="{{ $rx->nama_obat }}" class="form-control form-control-sm" required></div>
                                <div class="col-md-3"><input type="text" name="dosis" value="{{ $rx->dosis }}" class="form-control form-control-sm" required></div>
                                <div class="col-md-3"><input type="text" name="aturan_pakai" value="{{ $rx->aturan_pakai }}" class="form-control form-control-sm" required></div>
                                <div class="col-md-2 d-flex gap-1">
                                    <button class="btn btn-sm btn-telkom w-100" title="Simpan revisi"><i class="bi bi-check-lg"></i></button>
                                </div>
                            </form>
                            <form action="{{ route('dokter.resep.destroy', $rx->id) }}" method="POST" class="mt-2" onsubmit="return confirm('Hapus draf resep ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-ghost text-danger p-0"><i class="bi bi-trash"></i> Hapus obat</button>
                            </form>
                        @else
                            <div class="small text-muted">{{ $rx->dosis }} · {{ $rx->aturan_pakai }}</div>
                        @endif
                    </div>
                @empty
                    <div class="text-muted small">Tidak ada resep obat untuk kunjungan ini.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@empty
<div class="card"><div class="empty"><i class="bi bi-journal-medical"></i>Belum ada riwayat pemeriksaan selesai.</div></div>
@endforelse
@endsection

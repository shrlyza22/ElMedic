@extends('layouts.app')
@section('title', __('Pemeriksaan'))
@section('content')
@php $daftarObat = old('obat') ?: [[]]; @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Pemeriksaan') }}</h1>
    </div>
    <a href="{{ route('dokter.dashboard') }}" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left"></i> {{ __('Kembali') }}</a>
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
                <div class="info-row"><span>{{ __('No. Antrean') }}</span><span class="queue-no">#{{ str_pad($queue->nomor_urut, 3, '0', STR_PAD_LEFT) }}</span></div>
                <div class="info-row"><span>{{ __('Prodi') }}</span><span>{{ $queue->mahasiswa->prodi ?? '-' }}</span></div>
                <div class="info-row"><span>{{ __('Sumber') }}</span><span>{{ $queue->sumber === 'WALK_IN' ? __('Walk-in') : __('Online') }}</span></div>
                <div class="info-row"><span>{{ __('Status') }}</span><span>@include('partials.status', ['status' => $queue->status])</span></div>
                <div class="mt-3 p-3 rounded-3" style="background:var(--em-bg)">
                    <div class="section-label mb-1">{{ __('Keluhan awal') }}</div>
                    <div>{{ $queue->keluhan_awal }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8 order-lg-1">
        <form action="{{ route('dokter.periksa.simpan', $queue->id) }}" method="POST">
            @csrf
            <div class="card mb-4">
                <div class="card-header-lite"><h6><i class="bi bi-journal-medical text-danger"></i> {{ __('Hasil Pemeriksaan') }}</h6></div>
                <div class="card-body-lite">
                    <div class="mb-3">
                        <label class="form-label">{{ __('Keluhan') }}</label>
                        <textarea name="keluhan" class="form-control" rows="2" required>{{ old('keluhan', $record->keluhan) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Diagnosis') }}</label>
                        <input type="text" name="diagnosis" value="{{ old('diagnosis', $record->diagnosis) }}" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label">{{ __('Tindakan') }}</label>
                        <textarea name="tindakan" class="form-control" rows="3" required>{{ old('tindakan', $record->tindakan) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header-lite">
                    <h6><i class="bi bi-capsule-pill text-danger"></i> {{ __('Draf Resep Obat') }}</h6>
                    <button type="button" class="btn btn-sm btn-soft" id="tambah-obat-btn"><i class="bi bi-plus-lg"></i> {{ __('Tambah Obat') }}</button>
                </div>
                <div class="card-body-lite">
                    <div id="daftar-obat" class="d-flex flex-column gap-2">
                        @foreach($daftarObat as $i => $obat)
                            @include('dokter.partials.baris-obat', ['i' => $i, 'obat' => $obat])
                        @endforeach
                    </div>
                    <div class="form-text mt-2">{{ __('Kosongkan jika pasien tidak memerlukan obat. Resep akan diverifikasi resepsionis sebelum tampil di riwayat pasien.') }}</div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header-lite"><h6><i class="bi bi-file-earmark-text text-danger"></i> {{ __('Surat Keterangan Sakit (SKS)') }}</h6><span class="tag">{{ __('Opsional') }}</span></div>
                <div class="card-body-lite">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">{{ __('Jumlah Hari (1–7)') }}</label><input type="number" name="jumlah_hari_sks" min="1" max="7" value="{{ old('jumlah_hari_sks') }}" class="form-control" placeholder="2"></div>
                        <div class="col-md-6"><label class="form-label">{{ __('Tanggal Mulai') }}</label><input type="date" name="tanggal_mulai_sks" value="{{ old('tanggal_mulai_sks', today()->toDateString()) }}" class="form-control"></div>
                    </div>
                    <div class="form-text mt-2">{{ __('Isi jumlah hari untuk mengajukan SKS. Kosongkan jika pasien tidak memerlukan.') }}</div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('dokter.dashboard') }}" class="btn btn-ghost">{{ __('Batal') }}</a>
                <button class="btn btn-telkom btn-lg"><i class="bi bi-check2-circle"></i> {{ __('Simpan & Selesaikan') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<template id="baris-obat">@include('dokter.partials.baris-obat', ['i' => '__I__', 'obat' => []])</template>
<script>
(() => {
    const container = document.getElementById('daftar-obat');
    const addBtn = document.getElementById('tambah-obat-btn');
    let index = {{ max(array_keys($daftarObat)) + 1 }};
    const template = document.getElementById('baris-obat').innerHTML;

    const syncButtons = () => {
        const rows = container.querySelectorAll('.obat-row');
        rows.forEach((row) => {
            row.querySelector('.hapus-obat-btn').disabled = rows.length === 1;
        });
    };

    addBtn.addEventListener('click', () => {
        container.insertAdjacentHTML('beforeend', template.replaceAll('__I__', index));
        index++;
        syncButtons();
    });

    syncButtons();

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

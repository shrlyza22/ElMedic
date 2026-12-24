@extends('layouts.app')
@section('title', __('Riwayat Pemeriksaan'))
@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Riwayat Pemeriksaan') }}</h1>
    </div>
</div>

@forelse($riwayat as $q)
@php $rec = $q->medicalRecord; @endphp
<div class="card mb-4">
    <div class="card-header-lite">
        <div>
            <h6>{{ $q->mahasiswa->nama }} <small class="text-muted fw-normal">({{ $q->mahasiswa->nim ?? '-' }})</small></h6>
            <small class="text-muted"><i class="bi bi-calendar3"></i> {{ ($q->waktu_selesai ?? $q->waktu_daftar)->translatedFormat('d M Y, H:i') }} · {{ __('Antrean #:nomor', ['nomor' => str_pad($q->nomor_urut, 3, '0', STR_PAD_LEFT)]) }}</small>
        </div>
        @if($rec->sickNote)
            @include('partials.status', ['status' => $rec->sickNote->status])
        @endif
    </div>
    <div class="card-body-lite">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="section-label mb-2">{{ __('Rekam Medis (Ubah Diagnosis / Tindakan)') }}</div>
                <form action="{{ route('dokter.rekam_medis.update', $rec->id) }}" method="POST" class="d-flex flex-column gap-2">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="form-label small mb-1">{{ __('Keluhan') }}</label>
                        <textarea name="keluhan" rows="2" class="form-control form-control-sm" required>{{ $rec->keluhan }}</textarea>
                    </div>
                    <div>
                        <label class="form-label small mb-1">{{ __('Diagnosis') }}</label>
                        <input type="text" name="diagnosis" value="{{ $rec->diagnosis }}" class="form-control form-control-sm" required>
                    </div>
                    <div>
                        <label class="form-label small mb-1">{{ __('Tindakan') }}</label>
                        <textarea name="tindakan" rows="2" class="form-control form-control-sm" required>{{ $rec->tindakan }}</textarea>
                    </div>
                    <div>
                        <button class="btn btn-sm btn-soft"><i class="bi bi-save"></i> {{ __('Simpan Perubahan Rekam Medis') }}</button>
                    </div>
                </form>

                <div class="section-label mt-4 mb-2">{{ __('Surat Keterangan Sakit') }}</div>
                @if($rec->sickNote?->status === 'DITERBITKAN')
                    <div class="small"><i class="bi bi-check-circle-fill text-success"></i> {{ __('Diterbitkan') }} · {{ $rec->sickNote->nomor_surat }} · {{ __(':jumlah hari', ['jumlah' => $rec->sickNote->jumlah_hari]) }}</div>
                @else
                    <form action="{{ route('dokter.sks.ajukan', $rec->id) }}" method="POST" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-4">
                            <label class="form-label small mb-1">{{ __('Jumlah hari') }}</label>
                            <input type="number" name="jumlah_hari_sks" min="1" max="7" value="{{ $rec->sickNote->jumlah_hari ?? '' }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-8">
                            <label class="form-label small mb-1">{{ __('Tanggal mulai') }}</label>
                            <input type="date" name="tanggal_mulai_sks" value="{{ $rec->sickNote ? \Carbon\Carbon::parse($rec->sickNote->tanggal_mulai)->toDateString() : today()->toDateString() }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-sm btn-soft"><i class="bi bi-file-earmark-plus"></i> {{ $rec->sickNote ? __('Ubah SKS') : __('Ajukan SKS') }}</button>
                            @if($rec->sickNote)<span class="small text-muted ms-2">{{ __('Menunggu diterbitkan resepsionis') }}</span>@endif
                        </div>
                    </form>
                    @if($rec->sickNote)
                        <form action="{{ route('dokter.sks.batal', $rec->id) }}" method="POST" class="mt-2" onsubmit="return confirm({{ Js::from(__('Batalkan pengajuan SKS ini?')) }})">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-ghost text-danger p-0"><i class="bi bi-x-circle"></i> {{ __('Batalkan SKS') }}</button>
                        </form>
                    @endif
                @endif
            </div>

            <div class="col-lg-7">
                <div class="section-label mb-2">{{ __('Daftar Resep Obat') }}</div>
                @forelse($rec->prescriptions as $rx)
                    <div class="p-3 rounded-3 mb-2 border {{ $rx->status === 'REVISI' ? 'border-danger bg-danger-subtle' : '' }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>{{ $rx->nama_obat }}</strong>
                            @include('partials.status', ['status' => $rx->status])
                        </div>
                        @if($rx->catatan_revisi)
                            <div class="small text-danger mb-2"><i class="bi bi-exclamation-triangle-fill"></i> {{ __('Catatan resepsionis: :catatan', ['catatan' => $rx->catatan_revisi]) }}</div>
                        @endif

                        @if($rx->status !== 'DIKONFIRMASI')
                            <form action="{{ route('dokter.resep.update', $rx->id) }}" method="POST" class="row g-2 align-items-end">
                                @csrf
                                @method('PUT')
                                <div class="col-md-4"><input type="text" name="nama_obat" value="{{ $rx->nama_obat }}" class="form-control form-control-sm" required></div>
                                <div class="col-md-3"><input type="text" name="dosis" value="{{ $rx->dosis }}" class="form-control form-control-sm" required></div>
                                <div class="col-md-3"><input type="text" name="aturan_pakai" value="{{ $rx->aturan_pakai }}" class="form-control form-control-sm" required></div>
                                <div class="col-md-2 d-flex gap-1">
                                    <button class="btn btn-sm btn-telkom w-100" title="{{ __('Simpan revisi') }}"><i class="bi bi-check-lg"></i></button>
                                </div>
                            </form>
                            <form action="{{ route('dokter.resep.destroy', $rx->id) }}" method="POST" class="mt-2" onsubmit="return confirm({{ Js::from(__('Hapus draf resep ini?')) }})">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-ghost text-danger p-0"><i class="bi bi-trash"></i> {{ __('Hapus obat') }}</button>
                            </form>
                        @else
                            <div class="small text-muted">{{ $rx->dosis }} · {{ $rx->aturan_pakai }}</div>
                        @endif
                    </div>
                @empty
                    <div class="text-muted small mb-2">{{ __('Tidak ada resep obat untuk kunjungan ini.') }}</div>
                @endforelse

                <form action="{{ route('dokter.resep.store', $rec->id) }}" method="POST" class="row g-2 align-items-end mt-1">
                    @csrf
                    <div class="col-12 small fw-semibold">{{ __('Tambah obat') }}</div>
                    <div class="col-md-4"><input type="text" name="nama_obat" class="form-control form-control-sm" placeholder="{{ __('Nama obat') }}" required></div>
                    <div class="col-md-3"><input type="text" name="dosis" class="form-control form-control-sm" placeholder="{{ __('Dosis') }}" required></div>
                    <div class="col-md-3"><input type="text" name="aturan_pakai" class="form-control form-control-sm" placeholder="{{ __('Aturan pakai') }}" required></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-soft w-100" title="{{ __('Tambah obat') }}"><i class="bi bi-plus-lg"></i></button></div>
                </form>
            </div>
        </div>
    </div>
</div>
@empty
<div class="card"><div class="empty"><i class="bi bi-journal-medical"></i>{{ __('Belum ada riwayat pemeriksaan selesai.') }}</div></div>
@endforelse
@endsection

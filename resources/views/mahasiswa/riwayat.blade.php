@extends('layouts.app')
@section('title', __('Riwayat & SKS'))
@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Riwayat Kunjungan') }}</h1>
    </div>
</div>

@forelse($riwayat as $q)
@php $rec = $q->medicalRecord; $sks = $rec?->sickNote; @endphp
<div class="card mb-4">
    <div class="card-header-lite">
        <div class="d-flex align-items-center gap-3">
            @if($q->schedule->doctor->foto_tampil)
                <img src="{{ asset($q->schedule->doctor->foto_tampil) }}" alt="{{ __('Foto Dokter') }}" class="em-avatar lg object-fit-cover" style="padding:0;">
            @else
                <span class="em-avatar lg">{{ strtoupper(mb_substr(preg_replace('/^drg?\.?\s*/i', '', $q->schedule->doctor->nama), 0, 1)) }}</span>
            @endif
            <div>
                <h6>{{ $q->schedule->doctor->nama }}</h6>
                <small class="text-muted"><i class="bi bi-calendar3"></i> {{ $q->waktu_daftar->translatedFormat('d M Y, H:i') }} · {{ __('Poli ' . ($q->schedule->doctor->doctorProfile->jenis_poli ?? '-')) }}</small>
            </div>
        </div>
        @if($sks && $sks->status === 'DITERBITKAN')
            <a href="{{ route('mahasiswa.sks.unduh', $sks->id) }}" class="btn btn-telkom btn-sm"><i class="bi bi-file-earmark-pdf"></i> {{ __('Unduh SKS') }}</a>
        @elseif($sks)
            <span class="pill pill-warning">{{ __('SKS menunggu diterbitkan') }}</span>
        @endif
    </div>

    @if($rec)
    <div class="card-body-lite">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="section-label">{{ __('Hasil Pemeriksaan') }}</div>
                <div class="info-row"><span>{{ __('Keluhan') }}</span><span>{{ $rec->keluhan }}</span></div>
                <div class="info-row"><span>{{ __('Diagnosis') }}</span><span>{{ $rec->diagnosis }}</span></div>
                <div class="info-row"><span>{{ __('Tindakan') }}</span><span>{{ $rec->tindakan }}</span></div>
            </div>
            <div class="col-md-6">
                @php $resep = $rec->prescriptions->where('status_tampil', true); @endphp
                <div class="d-flex justify-content-between align-items-center">
                    <div class="section-label">{{ __('Resep Obat') }}</div>
                    @if($resep->isNotEmpty())
                        <a href="{{ route('mahasiswa.resep.unduh', $rec->id) }}" class="btn btn-soft btn-sm"><i class="bi bi-file-earmark-pdf"></i> {{ __('Unduh Resep') }}</a>
                    @endif
                </div>
                @forelse($resep as $rx)
                    <div class="d-flex gap-3 align-items-start mb-2 p-3 rounded-3" style="background:var(--em-bg)">
                        <i class="bi bi-capsule-pill text-danger fs-5"></i>
                        <div>
                            <div class="fw-semibold">{{ $rx->nama_obat }} <span class="tag">{{ $rx->dosis }}</span></div>
                            <small class="text-muted">{{ $rx->aturan_pakai }}</small>
                        </div>
                    </div>
                @empty
                    <div class="text-muted small"><i class="bi bi-info-circle"></i>
                        {{ $rec->prescriptions->isNotEmpty() ? __('Resep sedang diverifikasi resepsionis.') : __('Tidak ada resep obat.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
    @endif

    <div class="px-4 py-3 border-top" style="background:#fafbfd;border-radius:0 0 var(--em-radius) var(--em-radius)">
        @if($q->review)
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small">{{ __('Ulasan Anda:') }}</span>
                <span class="stars-static">{{ str_repeat('★', $q->review->rating) }}{{ str_repeat('☆', 5 - $q->review->rating) }}</span>
                @if($q->review->komentar)<span class="small">“{{ $q->review->komentar }}”</span>@endif
                @unless($q->review->status_tampil)<span class="tag">{{ __('Disembunyikan klinik') }}</span>@endunless
                <div class="ms-auto d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-ghost" data-bs-toggle="collapse" data-bs-target="#edit-rev-{{ $q->id }}"><i class="bi bi-pencil"></i> {{ __('Ubah') }}</button>
                    <form action="{{ route('mahasiswa.ulasan.hapus', $q->id) }}" method="POST" class="m-0" onsubmit="return confirm({{ Js::from(__('Hapus ulasan ini?')) }})">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-ghost text-danger"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            </div>
        @endif
        <div class="{{ $q->review ? 'collapse mt-2' : '' }}" id="edit-rev-{{ $q->id }}">
            <form action="{{ route('mahasiswa.ulasan', $q->id) }}" method="POST" class="d-flex align-items-center gap-3 flex-wrap">
                @csrf
                <span class="small fw-semibold">{{ $q->review ? __('Ubah ulasan') : __('Beri ulasan') }}</span>
                <div class="star-rating">
                    @for($i = 5; $i >= 1; $i--)
                        <input type="radio" id="star{{ $q->id }}-{{ $i }}" name="rating" value="{{ $i }}" {{ $i === $q->review?->rating ? 'checked' : '' }} required>
                        <label for="star{{ $q->id }}-{{ $i }}" title="{{ __(':jumlah bintang', ['jumlah' => $i]) }}">★</label>
                    @endfor
                </div>
                <input type="text" name="komentar" maxlength="500" value="{{ $q->review->komentar ?? '' }}" class="form-control form-control-sm flex-grow-1" style="min-width:200px;width:auto" placeholder="{{ __('Bagaimana pelayanan dokternya?') }}">
                <button class="btn btn-soft btn-sm">{{ $q->review ? __('Simpan') : __('Kirim') }}</button>
            </form>
        </div>
    </div>
</div>
@empty
<div class="card"><div class="empty"><i class="bi bi-file-earmark-medical"></i>{{ __('Belum ada riwayat pemeriksaan selesai.') }}</div></div>
@endforelse
@endsection

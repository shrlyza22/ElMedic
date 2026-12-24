@extends('layouts.app')
@section('title', __('Resep & SKS'))
@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Resep & SKS') }}</h1>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header-lite">
        <h6><i class="bi bi-capsule-pill text-danger"></i> {{ __('Resep Masuk') }}</h6>
        <span class="tag">{{ __(':jumlah resep', ['jumlah' => $prescriptions->count()]) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>{{ __('Pasien') }}</th><th>{{ __('Dokter') }}</th><th>{{ __('Obat') }}</th><th>{{ __('Dosis') }}</th><th>{{ __('Aturan Pakai') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Aksi') }}</th></tr></thead>
            <tbody>
            @forelse($prescriptions as $rx)
                @php $q = $rx->medicalRecord->queue; @endphp
                <tr>
                    <td><div class="fw-semibold">{{ $q->mahasiswa->nama }}</div><small class="text-muted">{{ $q->mahasiswa->nim }}</small></td>
                    <td class="text-muted">{{ $q->schedule->doctor->nama }}</td>
                    <td class="fw-semibold">
                        {{ $rx->nama_obat }}
                        @if($rx->catatan_revisi)
                            <div class="small text-danger fw-normal mt-1"><i class="bi bi-chat-left-text"></i> {{ __('Revisi: :catatan', ['catatan' => $rx->catatan_revisi]) }}</div>
                        @endif
                    </td>
                    <td>{{ $rx->dosis }}</td>
                    <td class="text-muted">{{ $rx->aturan_pakai }}</td>
                    <td>@include('partials.status', ['status' => $rx->status])</td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1 align-items-center flex-wrap justify-content-end">
                            @if($rx->status === 'DRAF')
                            <form action="{{ route('resepsionis.resep.konfirmasi', $rx->id) }}" method="POST" class="m-0">
                                @csrf
                                <button class="btn btn-sm btn-telkom"><i class="bi bi-check-lg"></i> {{ __('Konfirmasi') }}</button>
                            </form>
                            @endif
                            <button type="button" class="btn btn-sm btn-soft" data-bs-toggle="collapse" data-bs-target="#revisi-{{ $rx->id }}">
                                <i class="bi bi-pencil-square"></i> {{ __('Minta Revisi') }}
                            </button>
                        </div>
                        <div class="collapse mt-2 text-start" id="revisi-{{ $rx->id }}">
                            <form action="{{ route('resepsionis.resep.revisi', $rx->id) }}" method="POST" class="d-flex gap-1">
                                @csrf
                                <input type="text" name="catatan_revisi" class="form-control form-control-sm" placeholder="{{ __('Catatan revisi untuk dokter...') }}" value="{{ $rx->catatan_revisi }}" required maxlength="300">
                                <button class="btn btn-sm btn-dark text-nowrap">{{ __('Kirim') }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty py-4"><i class="bi bi-check2-all"></i>{{ __('Semua resep sudah dikonfirmasi.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header-lite">
        <h6><i class="bi bi-file-earmark-text text-danger"></i> {{ __('SKS Siap Diterbitkan') }}</h6>
        <span class="tag">{{ __(':jumlah surat', ['jumlah' => $sickNotes->count()]) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>{{ __('Pasien') }}</th><th>{{ __('Dokter') }}</th><th>{{ __('Lama Istirahat') }}</th><th>{{ __('Periode') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Aksi') }}</th></tr></thead>
            <tbody>
            @forelse($sickNotes as $sn)
                @php $q = $sn->medicalRecord->queue; @endphp
                <tr>
                    <td><div class="fw-semibold">{{ $q->mahasiswa->nama }}</div><small class="text-muted">{{ $q->mahasiswa->nim }}</small></td>
                    <td class="text-muted">{{ $q->schedule->doctor->nama }}</td>
                    <td class="fw-semibold">{{ __(':jumlah hari', ['jumlah' => $sn->jumlah_hari]) }}</td>
                    <td class="text-muted text-nowrap">{{ \Carbon\Carbon::parse($sn->tanggal_mulai)->translatedFormat('d M') }} – {{ \Carbon\Carbon::parse($sn->tanggal_selesai)->translatedFormat('d M Y') }}</td>
                    <td>@include('partials.status', ['status' => $sn->status])</td>
                    <td class="text-end">
                        <form action="{{ route('resepsionis.sks.terbitkan', $sn->id) }}" method="POST" onsubmit="return confirm({{ Js::from(__('Terbitkan SKS ini? Nomor surat akan dibuat otomatis.')) }})">
                            @csrf
                            <button class="btn btn-sm btn-telkom"><i class="bi bi-send-check"></i> {{ __('Terbitkan') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty py-4"><i class="bi bi-check2-all"></i>{{ __('Tidak ada SKS yang menunggu diterbitkan.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

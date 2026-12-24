@extends('layouts.app')
@section('title', __('Antrean Pasien'))
@section('content')
@php
    $menunggu = $queues->where('status', 'MENUNGGU')->count();
    $siap     = $queues->whereIn('status', ['DIPANGGIL', 'DIPERIKSA'])->count();
    $selesai  = $queues->where('status', 'SELESAI')->count();
@endphp
<div class="page-head">
    <div>
        <h1>{{ __('Antrean Pasien') }}</h1>
        <p>{{ now()->translatedFormat('l, d F Y') }} · {{ __('Diperbarui otomatis tiap 15 detik') }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('dokter.riwayat') }}" class="btn btn-soft btn-sm"><i class="bi bi-journal-check"></i> {{ __('Riwayat & Revisi') }} @if($revisiCount > 0)<span class="badge bg-danger ms-1">{{ $revisiCount }}</span>@endif</a>
        <a href="{{ route('dokter.dashboard') }}" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-clockwise"></i> {{ __('Muat ulang') }}</a>
    </div>
</div>

<div data-live="revisi">
@if($revisiCount > 0)
<div class="alert alert-warning d-flex justify-content-between align-items-center mb-4">
    <div><i class="bi bi-exclamation-circle-fill me-1"></i> {{ __('Ada :jumlah resep yang diminta revisi oleh resepsionis.', ['jumlah' => $revisiCount]) }}</div>
    <a href="{{ route('dokter.riwayat') }}" class="btn btn-sm btn-dark">{{ __('Tinjau & Revisi') }}</a>
</div>
@endif
</div>

<div class="row g-3 mb-4" data-live="statistik">
    <div class="col-4"><div class="card stat"><span class="stat-icon d-none d-sm-grid" style="background:#fff4db;color:#a15c00"><i class="bi bi-hourglass-split"></i></span><div><div class="stat-value">{{ $menunggu }}</div><div class="stat-label">{{ __('Menunggu') }}</div></div></div></div>
    <div class="col-4"><div class="card stat"><span class="stat-icon d-none d-sm-grid" style="background:#e0f2fe;color:#0369a1"><i class="bi bi-person-check"></i></span><div><div class="stat-value">{{ $siap }}</div><div class="stat-label">{{ __('Siap diperiksa') }}</div></div></div></div>
    <div class="col-4"><div class="card stat"><span class="stat-icon d-none d-sm-grid" style="background:#dcfce7;color:#166534"><i class="bi bi-check2-circle"></i></span><div><div class="stat-value">{{ $selesai }}</div><div class="stat-label">{{ __('Selesai') }}</div></div></div></div>
</div>

<div class="card overflow-hidden" data-live="antrean">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>{{ __('No') }}</th><th>{{ __('Mahasiswa') }}</th><th>{{ __('NIM') }}</th><th>{{ __('Keluhan Awal') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Aksi') }}</th></tr></thead>
            <tbody>
            @forelse($queues as $q)
                <tr>
                    <td class="queue-no">#{{ str_pad($q->nomor_urut, 3, '0', STR_PAD_LEFT) }}</td>
                    <td class="fw-semibold">{{ $q->mahasiswa->nama }}</td>
                    <td class="text-muted">{{ $q->mahasiswa->nim }}</td>
                    <td class="text-muted" style="max-width:260px">{{ $q->keluhan_awal }}</td>
                    <td>@include('partials.status', ['status' => $q->status])</td>
                    <td class="text-end">
                        @if(in_array($q->status, ['DIPANGGIL', 'DIPERIKSA']))
                            <a href="{{ route('dokter.periksa', $q->id) }}" class="btn btn-sm btn-telkom">
                                <i class="bi bi-clipboard2-pulse"></i> {{ $q->status === 'DIPERIKSA' ? __('Lanjutkan') : __('Periksa') }}
                            </a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><i class="bi bi-inbox"></i>{{ __('Belum ada pasien hari ini.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

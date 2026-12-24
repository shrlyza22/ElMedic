@extends('layouts.app')
@section('title', __('Panel Antrean'))
@section('content')
@php
    $menunggu  = $queues->where('status', 'MENUNGGU')->count();
    $dipanggil = $queues->where('status', 'DIPANGGIL')->count();
    $diperiksa = $queues->where('status', 'DIPERIKSA')->count();
    $selesai   = $queues->where('status', 'SELESAI')->count();
    $sedang    = $queues->where('status', 'DIPANGGIL')->first();
@endphp
<div class="page-head">
    <div>
        <h1>{{ __('Panel Antrean') }}</h1>
        <p>{{ now()->translatedFormat('l, d F Y') }}</p>
    </div>
</div>

@if($schedules->isEmpty())
    <div class="card" data-live="kosong"><div class="empty"><i class="bi bi-calendar-x"></i>{{ __('Tidak ada dokter yang praktik hari ini sesuai jadwal mingguan.') }}<br>
        <a href="{{ route('resepsionis.jadwal') }}" class="fw-semibold">{{ __('Buka sesi tambahan') }}</a> {{ __('jika klinik tetap melayani hari ini.') }}</div></div>
@else
    {{-- Pilih sesi --}}
    <div class="d-flex gap-2 mb-4 overflow-auto pb-1">
        @foreach($schedules as $s)
            <a href="{{ route('resepsionis.dashboard', ['schedule_id' => $s->id]) }}"
               class="btn {{ (int)$selectedScheduleId === $s->id ? 'btn-telkom' : 'btn-ghost' }} text-nowrap">
                {{ $s->doctor->nama }} <span class="opacity-75 small ms-1">{{ $s->mulai_pada->format('H:i') }}–{{ $s->selesai_pada->format('H:i') }}</span>
            </a>
        @endforeach
    </div>

    {{-- Statistik --}}
    <div class="row g-3 mb-4" data-live="statistik">
        <div class="col-6 col-lg-3"><div class="card stat"><span class="stat-icon" style="background:#fff4db;color:#a15c00"><i class="bi bi-hourglass-split"></i></span><div><div class="stat-value">{{ $menunggu }}</div><div class="stat-label">{{ __('Menunggu') }}</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card stat"><span class="stat-icon" style="background:#e0f2fe;color:#0369a1"><i class="bi bi-megaphone"></i></span><div><div class="stat-value">{{ $dipanggil }}</div><div class="stat-label">{{ __('Dipanggil') }}</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card stat"><span class="stat-icon" style="background:#ede9fe;color:#5b21b6"><i class="bi bi-activity"></i></span><div><div class="stat-value">{{ $diperiksa }}</div><div class="stat-label">{{ __('Diperiksa') }}</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card stat"><span class="stat-icon" style="background:#dcfce7;color:#166534"><i class="bi bi-check2-circle"></i></span><div><div class="stat-value">{{ $selesai }}</div><div class="stat-label">{{ __('Selesai') }}</div></div></div></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-5" data-live="panggil">
            <div class="card h-100">
                <div class="card-header-lite"><h6><i class="bi bi-megaphone-fill text-danger"></i> {{ __('Panggil Antrean') }}</h6></div>
                <div class="card-body-lite">
                    @if($sedang)
                        <div class="p-3 rounded-3 mb-3 d-flex align-items-center gap-3" style="background:var(--em-red-soft)">
                            <div class="queue-no" style="font-size:2rem">#{{ str_pad($sedang->nomor_urut, 3, '0', STR_PAD_LEFT) }}</div>
                            <div class="lh-sm"><div class="small text-muted">{{ __('Sedang dipanggil') }}</div><div class="fw-semibold">{{ $sedang->mahasiswa->nama }}</div></div>
                        </div>
                    @endif
                    <form action="{{ route('resepsionis.panggil', $selectedScheduleId) }}" method="POST">
                        @csrf
                        <button class="btn btn-telkom btn-lg w-100" {{ $menunggu < 1 ? 'disabled' : '' }}>
                            <i class="bi bi-megaphone"></i> {{ __('Panggil Nomor Berikutnya') }}
                        </button>
                    </form>
                    <div class="text-muted small mt-2 text-center">{{ $menunggu > 0 ? __(':jumlah pasien menunggu', ['jumlah' => $menunggu]) : __('Tidak ada pasien yang menunggu') }}</div>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header-lite"><h6><i class="bi bi-person-plus-fill text-danger"></i> {{ __('Pasien Walk-In') }}</h6></div>
                <div class="card-body-lite">
                    <form action="{{ route('resepsionis.walkin') }}" method="POST" class="row g-3">
                        @csrf
                        <div class="col-md-5">
                            <label class="form-label">{{ __('NIM Mahasiswa') }}</label>
                            <input type="text" name="nim" value="{{ old('nim') }}" class="form-control" placeholder="103032400086" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">{{ __('Sesi Dokter') }}</label>
                            <select name="schedule_id" class="form-select" required>
                                @foreach($schedules as $s)
                                    <option value="{{ $s->id }}" {{ (int)$selectedScheduleId === $s->id ? 'selected' : '' }}>{{ $s->doctor->nama }} ({{ $s->mulai_pada->format('H:i') }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Keluhan') }}</label>
                            <input type="text" name="keluhan_awal" value="{{ old('keluhan_awal') }}" class="form-control" placeholder="{{ __('Keluhan singkat pasien') }}" required>
                        </div>
                        <div class="col-12"><button class="btn btn-dark"><i class="bi bi-plus-lg"></i> {{ __('Daftarkan Walk-In') }}</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel antrean --}}
    <div class="card" data-live="antrean">
        <div class="card-header-lite">
            <h6>{{ __('Daftar Antrean') }}</h6>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <small class="text-muted"><i class="bi bi-arrow-repeat"></i> {{ __('Diperbarui otomatis tiap 15 detik') }}</small>
                <span class="tag">{{ __(':jumlah pasien', ['jumlah' => $queues->count()]) }}</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('No') }}</th><th>{{ __('Mahasiswa') }}</th><th>{{ __('NIM') }}</th><th>{{ __('Keluhan') }}</th><th>{{ __('Sumber') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Aksi') }}</th></tr></thead>
                <tbody>
                @forelse($queues as $q)
                    <tr class="{{ $q->status === 'DIPANGGIL' ? 'table-active' : '' }}">
                        <td class="queue-no">#{{ str_pad($q->nomor_urut, 3, '0', STR_PAD_LEFT) }}</td>
                        <td class="fw-semibold">{{ $q->mahasiswa->nama }}</td>
                        <td class="text-muted">{{ $q->mahasiswa->nim }}</td>
                        <td class="text-muted" style="max-width:220px">{{ \Illuminate\Support\Str::limit($q->keluhan_awal, 50) }}</td>
                        <td><span class="tag">{{ $q->sumber === 'WALK_IN' ? __('Walk-in') : __('Online') }}</span></td>
                        <td>@include('partials.status', ['status' => $q->status])</td>
                        <td class="text-end">
                            @if($q->status === 'DIPANGGIL')
                                <form action="{{ route('resepsionis.tidak_hadir', $q->id) }}" method="POST" onsubmit="return confirm({{ Js::from(__('Tandai pasien ini tidak hadir?')) }})">
                                    @csrf
                                    <button class="btn btn-sm btn-soft">{{ __('Tidak Hadir') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty py-4"><i class="bi bi-inbox"></i>{{ __('Belum ada antrean di sesi ini.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

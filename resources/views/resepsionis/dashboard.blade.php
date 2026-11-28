@extends('layouts.app')
@section('title', 'Panel Antrean')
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
        <h1>Panel Antrean</h1>
        <p>{{ now()->translatedFormat('l, d F Y') }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('resepsionis.jadwal') }}" class="btn btn-ghost btn-sm"><i class="bi bi-calendar-week"></i> Jadwal & Libur</a>
        <a href="{{ route('resepsionis.resep_sks') }}" class="btn btn-soft btn-sm"><i class="bi bi-clipboard2-check"></i> Verifikasi Resep & SKS</a>
    </div>
</div>

@if($schedules->isEmpty())
    <div class="card"><div class="empty"><i class="bi bi-calendar-x"></i>Belum ada sesi praktik hari ini.<br><a href="{{ route('resepsionis.jadwal') }}" class="fw-semibold">Buat jadwal sesi</a></div></div>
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
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="card stat"><span class="stat-icon" style="background:#fff4db;color:#a15c00"><i class="bi bi-hourglass-split"></i></span><div><div class="stat-value">{{ $menunggu }}</div><div class="stat-label">Menunggu</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card stat"><span class="stat-icon" style="background:#e0f2fe;color:#0369a1"><i class="bi bi-megaphone"></i></span><div><div class="stat-value">{{ $dipanggil }}</div><div class="stat-label">Dipanggil</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card stat"><span class="stat-icon" style="background:#ede9fe;color:#5b21b6"><i class="bi bi-activity"></i></span><div><div class="stat-value">{{ $diperiksa }}</div><div class="stat-label">Diperiksa</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card stat"><span class="stat-icon" style="background:#dcfce7;color:#166534"><i class="bi bi-check2-circle"></i></span><div><div class="stat-value">{{ $selesai }}</div><div class="stat-label">Selesai</div></div></div></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header-lite"><h6><i class="bi bi-megaphone-fill text-danger"></i> Panggil Antrean</h6></div>
                <div class="card-body-lite">
                    @if($sedang)
                        <div class="p-3 rounded-3 mb-3 d-flex align-items-center gap-3" style="background:var(--em-red-soft)">
                            <div class="queue-no" style="font-size:2rem">#{{ str_pad($sedang->nomor_urut, 3, '0', STR_PAD_LEFT) }}</div>
                            <div class="lh-sm"><div class="small text-muted">Sedang dipanggil</div><div class="fw-semibold">{{ $sedang->mahasiswa->nama }}</div></div>
                        </div>
                    @endif
                    <form action="{{ route('resepsionis.panggil', $selectedScheduleId) }}" method="POST">
                        @csrf
                        <button class="btn btn-telkom btn-lg w-100" {{ $menunggu < 1 ? 'disabled' : '' }}>
                            <i class="bi bi-megaphone"></i> Panggil Nomor Berikutnya
                        </button>
                    </form>
                    <div class="text-muted small mt-2 text-center">{{ $menunggu > 0 ? $menunggu . ' pasien menunggu' : 'Tidak ada pasien yang menunggu' }}</div>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header-lite"><h6><i class="bi bi-person-plus-fill text-danger"></i> Daftarkan Pasien Walk-In</h6></div>
                <div class="card-body-lite">
                    <form action="{{ route('resepsionis.walkin') }}" method="POST" class="row g-3">
                        @csrf
                        <div class="col-md-5">
                            <label class="form-label">NIM Mahasiswa</label>
                            <input type="text" name="nim" value="{{ old('nim') }}" class="form-control" placeholder="103032400086" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Sesi Dokter</label>
                            <select name="schedule_id" class="form-select" required>
                                @foreach($schedules as $s)
                                    <option value="{{ $s->id }}" {{ (int)$selectedScheduleId === $s->id ? 'selected' : '' }}>{{ $s->doctor->nama }} ({{ $s->mulai_pada->format('H:i') }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Keluhan</label>
                            <input type="text" name="keluhan_awal" value="{{ old('keluhan_awal') }}" class="form-control" placeholder="Keluhan singkat pasien" required>
                        </div>
                        <div class="col-12"><button class="btn btn-dark"><i class="bi bi-plus-lg"></i> Daftarkan Walk-In</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel antrean --}}
    <div class="card">
        <div class="card-header-lite"><h6>Daftar Antrean</h6><span class="tag">{{ $queues->count() }} pasien</span></div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>No</th><th>Mahasiswa</th><th>NIM</th><th>Keluhan</th><th>Sumber</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                @forelse($queues as $q)
                    <tr class="{{ $q->status === 'DIPANGGIL' ? 'table-active' : '' }}">
                        <td class="queue-no">#{{ str_pad($q->nomor_urut, 3, '0', STR_PAD_LEFT) }}</td>
                        <td class="fw-semibold">{{ $q->mahasiswa->nama }}</td>
                        <td class="text-muted">{{ $q->mahasiswa->nim }}</td>
                        <td class="text-muted" style="max-width:220px">{{ \Illuminate\Support\Str::limit($q->keluhan_awal, 50) }}</td>
                        <td><span class="tag">{{ $q->sumber === 'WALK_IN' ? 'Walk-in' : 'Online' }}</span></td>
                        <td>@include('partials.status', ['status' => $q->status])</td>
                        <td class="text-end">
                            @if($q->status === 'DIPANGGIL')
                                <form action="{{ route('resepsionis.tidak_hadir', $q->id) }}" method="POST" onsubmit="return confirm('Tandai pasien ini tidak hadir?')">
                                    @csrf
                                    <button class="btn btn-sm btn-soft">Tidak Hadir</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty py-4"><i class="bi bi-inbox"></i>Belum ada antrean di sesi ini.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

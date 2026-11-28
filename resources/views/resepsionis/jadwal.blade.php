@extends('layouts.app')
@section('title', 'Jadwal & Libur')
@section('content')
<div class="page-head">
    <div>
        <h1>Jadwal & Hari Libur</h1>
        <p>Atur jadwal praktik mingguan dokter dan tandai hari libur poli.</p>
    </div>
    <a href="{{ route('resepsionis.dashboard') }}" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header-lite"><h6><i class="bi bi-calendar-plus text-danger"></i> Tambah Jadwal & Buka Sesi</h6></div>
            <div class="card-body-lite">
                <form action="{{ route('resepsionis.jadwal.store') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label">Dokter</label>
                        <select name="doctor_id" class="form-select" required>
                            @foreach($doctors as $d)
                                <option value="{{ $d->id }}" {{ old('doctor_id') == $d->id ? 'selected' : '' }}>{{ $d->nama }} (Poli {{ $d->doctorProfile->jenis_poli ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Hari</label>
                        <select name="hari" class="form-select" required>
                            @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h)
                                <option {{ old('hari') === $h ? 'selected' : '' }}>{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Kuota</label>
                        <input type="number" name="kuota" min="1" value="{{ old('kuota', 20) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jam Mulai</label>
                        <input type="time" name="jam_mulai" value="{{ old('jam_mulai', '08:00') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jam Selesai</label>
                        <input type="time" name="jam_selesai" value="{{ old('jam_selesai', '16:00') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Sesi</label>
                        <input type="date" name="tanggal_sesi" value="{{ old('tanggal_sesi', now()->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="lintas_hari" value="1" id="lintas" {{ old('lintas_hari') ? 'checked' : '' }}>
                            <label class="form-check-label small" for="lintas">Sesi melewati tengah malam (lintas hari)</label>
                        </div>
                        <button class="btn btn-telkom"><i class="bi bi-check-lg"></i> Simpan Jadwal</button>
                    </div>
                    <div class="col-12 form-text mt-0">Sesi praktik akan otomatis dibuka pada tanggal yang dipilih.</div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header-lite"><h6><i class="bi bi-calendar-x text-danger"></i> Tambah Hari Libur</h6></div>
            <div class="card-body-lite">
                <form action="{{ route('resepsionis.holiday.store') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ old('tanggal') }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Poli</label>
                        <select name="jenis_poli" class="form-select" required>
                            <option value="UMUM" {{ old('jenis_poli') === 'UMUM' ? 'selected' : '' }}>Umum</option>
                            <option value="GIGI" {{ old('jenis_poli') === 'GIGI' ? 'selected' : '' }}>Gigi</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="keterangan" value="{{ old('keterangan') }}" class="form-control" placeholder="cth: Libur Nasional" required>
                    </div>
                    <div class="col-12"><button class="btn btn-dark"><i class="bi bi-plus-lg"></i> Tambah Libur</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header-lite"><h6>Jadwal Mingguan Dokter</h6></div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Dokter</th><th>Hari</th><th>Jam</th><th>Kuota</th></tr></thead>
                    <tbody>
                    @php $ada = false; @endphp
                    @foreach($doctors as $d)
                        @foreach($d->weeklySchedules as $w)
                            @php $ada = true; @endphp
                            <tr>
                                <td class="fw-semibold">{{ $d->nama }} <span class="tag ms-1">{{ $d->doctorProfile->jenis_poli ?? '-' }}</span></td>
                                <td>{{ $w->hari }}</td>
                                <td>{{ substr($w->jam_mulai, 0, 5) }} – {{ substr($w->jam_selesai, 0, 5) }} @if($w->lintas_hari)<span class="tag tag-red">lintas hari</span>@endif</td>
                                <td>{{ $w->kuota }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                    @unless($ada)
                        <tr><td colspan="4"><div class="empty py-4"><i class="bi bi-calendar2"></i>Belum ada jadwal mingguan.</div></td></tr>
                    @endunless
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header-lite"><h6>Daftar Hari Libur</h6></div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th>Poli</th><th>Keterangan</th></tr></thead>
                    <tbody>
                    @forelse($holidays as $h)
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ \Carbon\Carbon::parse($h->tanggal)->translatedFormat('d M Y') }}</td>
                            <td><span class="tag tag-red">{{ $h->jenis_poli }}</span></td>
                            <td class="text-muted">{{ $h->keterangan }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="empty py-4"><i class="bi bi-sun"></i>Belum ada hari libur.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

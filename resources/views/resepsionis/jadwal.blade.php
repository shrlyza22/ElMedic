@extends('layouts.app')
@section('title', 'Jadwal Dokter')
@section('content')
<div class="page-head">
    <div>
        <h1>Jadwal Dokter</h1>
    </div>
</div>

{{-- 1. Kelola Data Dokter (CRUD DoctorProfile) --}}
<div class="card mb-4">
    <div class="card-header-lite">
        <h6><i class="bi bi-person-badge text-danger"></i> Dokter</h6>
        <span class="tag">{{ $doctors->count() }} dokter</span>
    </div>
    <div class="card-body-lite border-bottom">
        <form action="{{ route('resepsionis.dokter.store') }}" method="POST" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label">Nama Dokter</label>
                <input type="text" name="nama" class="form-control" placeholder="dr. Nama Dokter" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="dokter@telkomuniversity.ac.id" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Poli</label>
                <select name="jenis_poli" class="form-select" required>
                    <option value="UMUM">UMUM</option>
                    <option value="GIGI">GIGI</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Password <small class="text-muted">(opsional)</small></label>
                <input type="password" name="password" class="form-control" placeholder="password123">
            </div>
            <div class="col-md-2">
                <button class="btn btn-telkom w-100"><i class="bi bi-plus-lg"></i> Tambah</button>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Nama</th><th>Email</th><th>Poli</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse($doctors as $d)
                <tr>
                    <td class="fw-semibold">{{ $d->nama }}</td>
                    <td class="text-muted">{{ $d->email }}</td>
                    <td><span class="tag tag-red">{{ $d->doctorProfile->jenis_poli ?? 'UMUM' }}</span></td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <button type="button" class="btn btn-sm btn-soft" data-bs-toggle="collapse" data-bs-target="#edit-doc-{{ $d->id }}">
                                <i class="bi bi-pencil"></i> Ubah
                            </button>
                            <form action="{{ route('resepsionis.dokter.destroy', $d->id) }}" method="POST" class="m-0" onsubmit="return confirm('Hapus dokter ini beserta jadwalnya?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-ghost text-danger"><i class="bi bi-trash"></i> Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <tr class="collapse" id="edit-doc-{{ $d->id }}">
                    <td colspan="4" class="bg-light">
                        <form action="{{ route('resepsionis.dokter.update', $d->id) }}" method="POST" class="row g-2 align-items-end p-2">
                            @csrf
                            @method('PUT')
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Nama</label>
                                <input type="text" name="nama" value="{{ $d->nama }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Email</label>
                                <input type="email" name="email" value="{{ $d->email }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-1">Poli</label>
                                <select name="jenis_poli" class="form-select form-select-sm" required>
                                    <option value="UMUM" {{ ($d->doctorProfile->jenis_poli ?? '') === 'UMUM' ? 'selected' : '' }}>UMUM</option>
                                    <option value="GIGI" {{ ($d->doctorProfile->jenis_poli ?? '') === 'GIGI' ? 'selected' : '' }}>GIGI</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-telkom w-100">Simpan</button>
                            </div>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="empty py-4"><i class="bi bi-person-x"></i>Belum ada data dokter.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- 2. Tambah Pola Jadwal & Tambah Hari Libur --}}
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header-lite"><h6><i class="bi bi-calendar-plus text-danger"></i> Tambah Jadwal</h6></div>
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
                            @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h)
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
                        <label class="form-label">Tanggal Sesi <small class="text-muted">(opsional)</small></label>
                        <input type="date" name="tanggal_sesi" value="{{ old('tanggal_sesi', now()->toDateString()) }}" class="form-control">
                    </div>
                    <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="lintas_hari" value="1" id="lintas" {{ old('lintas_hari') ? 'checked' : '' }}>
                            <label class="form-check-label small" for="lintas">Sesi melewati tengah malam (lintas hari)</label>
                        </div>
                        <button class="btn btn-telkom"><i class="bi bi-check-lg"></i> Simpan Jadwal</button>
                    </div>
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

{{-- 3. Daftar Jadwal Mingguan (Edit / Hapus / Buka Sesi) & Daftar Hari Libur (Hapus) --}}
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header-lite"><h6>Jadwal Mingguan Dokter</h6></div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Dokter</th><th>Hari & Jam</th><th>Kuota</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                    @php $ada = false; @endphp
                    @foreach($doctors as $d)
                        @foreach($d->weeklySchedules as $w)
                            @php $ada = true; @endphp
                            <tr>
                                <td class="fw-semibold">{{ $d->nama }} <span class="tag ms-1">{{ $d->doctorProfile->jenis_poli ?? '-' }}</span></td>
                                <td>{{ $w->hari }}, {{ substr($w->jam_mulai, 0, 5) }}–{{ substr($w->jam_selesai, 0, 5) }} @if($w->lintas_hari)<span class="tag tag-red">lintas hari</span>@endif</td>
                                <td>{{ $w->kuota }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <form action="{{ route('resepsionis.sesi.store') }}" method="POST" class="m-0">
                                            @csrf
                                            <input type="hidden" name="doctor_id" value="{{ $d->id }}">
                                            <input type="hidden" name="weekly_schedule_id" value="{{ $w->id }}">
                                            <input type="hidden" name="tanggal_sesi" value="{{ now()->toDateString() }}">
                                            <input type="hidden" name="jam_mulai" value="{{ substr($w->jam_mulai, 0, 5) }}">
                                            <input type="hidden" name="jam_selesai" value="{{ substr($w->jam_selesai, 0, 5) }}">
                                            <input type="hidden" name="kuota" value="{{ $w->kuota }}">
                                            <input type="hidden" name="lintas_hari" value="{{ $w->lintas_hari ? 1 : 0 }}">
                                            <button class="btn btn-sm btn-soft" title="Buka sesi untuk hari ini"><i class="bi bi-play-circle"></i> Buka Hari Ini</button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-ghost" data-bs-toggle="collapse" data-bs-target="#edit-ws-{{ $w->id }}"><i class="bi bi-pencil"></i></button>
                                        <form action="{{ route('resepsionis.jadwal.destroy', $w->id) }}" method="POST" class="m-0" onsubmit="return confirm('Hapus pola jadwal mingguan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-ghost text-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <tr class="collapse" id="edit-ws-{{ $w->id }}">
                                <td colspan="4" class="bg-light">
                                    <form action="{{ route('resepsionis.jadwal.update', $w->id) }}" method="POST" class="row g-2 align-items-end p-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">Hari</label>
                                            <select name="hari" class="form-select form-select-sm" required>
                                                @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h)
                                                    <option {{ $w->hari === $h ? 'selected' : '' }}>{{ $h }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">Mulai</label>
                                            <input type="time" name="jam_mulai" value="{{ substr($w->jam_mulai, 0, 5) }}" class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">Selesai</label>
                                            <input type="time" name="jam_selesai" value="{{ substr($w->jam_selesai, 0, 5) }}" class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">Kuota</label>
                                            <input type="number" name="kuota" min="1" value="{{ $w->kuota }}" class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-md-3">
                                            <button class="btn btn-sm btn-telkom w-100">Simpan Pola</button>
                                        </div>
                                    </form>
                                </td>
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
                <table class="table mb-0">
                    <thead><tr><th>Tanggal</th><th>Poli</th><th>Keterangan</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                    @forelse($holidays as $h)
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ \Carbon\Carbon::parse($h->tanggal)->translatedFormat('d M Y') }}</td>
                            <td><span class="tag tag-red">{{ $h->jenis_poli }}</span></td>
                            <td class="text-muted">{{ $h->keterangan }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-ghost" data-bs-toggle="collapse" data-bs-target="#edit-hl-{{ $h->id }}" title="Ubah"><i class="bi bi-pencil"></i></button>
                                    <form action="{{ route('resepsionis.holiday.destroy', $h->id) }}" method="POST" class="m-0" onsubmit="return confirm('Hapus hari libur ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-ghost text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr class="collapse" id="edit-hl-{{ $h->id }}">
                            <td colspan="4" class="bg-light">
                                <form action="{{ route('resepsionis.holiday.update', $h->id) }}" method="POST" class="row g-2 align-items-end p-2">
                                    @csrf
                                    @method('PUT')
                                    <div class="col-sm-4">
                                        <label class="form-label small mb-1">Tanggal</label>
                                        <input type="date" name="tanggal" value="{{ \Carbon\Carbon::parse($h->tanggal)->toDateString() }}" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-sm-3">
                                        <label class="form-label small mb-1">Poli</label>
                                        <select name="jenis_poli" class="form-select form-select-sm" required>
                                            <option value="UMUM" {{ $h->jenis_poli === 'UMUM' ? 'selected' : '' }}>Umum</option>
                                            <option value="GIGI" {{ $h->jenis_poli === 'GIGI' ? 'selected' : '' }}>Gigi</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-5">
                                        <label class="form-label small mb-1">Keterangan</label>
                                        <input type="text" name="keterangan" value="{{ $h->keterangan }}" maxlength="200" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-12"><button class="btn btn-sm btn-telkom">Simpan</button></div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty py-4"><i class="bi bi-sun"></i>Belum ada hari libur.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- 4. Kelola Sesi Praktik Harian (Buka / Tutup / Hapus) --}}
<div class="card">
    <div class="card-header-lite">
        <h6><i class="bi bi-clock-history text-danger"></i> Sesi Praktik <span class="tag ms-1">{{ $schedules->count() }} sesi</span></h6>
        <form action="{{ route('resepsionis.sesi.otomatis') }}" method="POST" class="m-0">
            @csrf
            <button class="btn btn-sm btn-telkom" title="Buat sesi dari jadwal mingguan untuk 7 hari ke depan"><i class="bi bi-calendar2-range"></i> Buat Sesi 7 Hari</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Dokter</th><th>Tanggal & Jam</th><th>Terisi / Kuota</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse($schedules as $s)
                <tr>
                    <td class="fw-semibold">{{ $s->doctor->nama }} <span class="tag ms-1">{{ $s->doctor->doctorProfile->jenis_poli ?? '-' }}</span></td>
                    <td>{{ $s->mulai_pada->translatedFormat('d M Y') }}, {{ $s->mulai_pada->format('H:i') }}–{{ $s->selesai_pada->format('H:i') }}</td>
                    <td>{{ $s->queues_count }} / {{ $s->kuota }}</td>
                    <td>@include('partials.status', ['status' => $s->status])</td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <button type="button" class="btn btn-sm btn-ghost" data-bs-toggle="collapse" data-bs-target="#edit-sesi-{{ $s->id }}" title="Ubah"><i class="bi bi-pencil"></i></button>
                            <form action="{{ route('resepsionis.sesi.toggle', $s->id) }}" method="POST" class="m-0">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm {{ $s->status === 'DIBUKA' ? 'btn-soft' : 'btn-telkom' }}">
                                    {{ $s->status === 'DIBUKA' ? 'Tutup Sesi' : 'Buka Sesi' }}
                                </button>
                            </form>
                            @if($s->queues_count === 0)
                                <form action="{{ route('resepsionis.sesi.destroy', $s->id) }}" method="POST" class="m-0" onsubmit="return confirm('Hapus sesi praktik ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-ghost text-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                <tr class="collapse" id="edit-sesi-{{ $s->id }}">
                    <td colspan="5" class="bg-light">
                        <form action="{{ route('resepsionis.sesi.update', $s->id) }}" method="POST" class="row g-2 align-items-end p-2">
                            @csrf
                            @method('PUT')
                            <div class="col-sm-3">
                                <label class="form-label small mb-1">Jam mulai</label>
                                <input type="time" name="jam_mulai" value="{{ $s->mulai_pada->format('H:i') }}" class="form-control form-control-sm" required {{ $s->queues_count ? 'readonly' : '' }}>
                            </div>
                            <div class="col-sm-3">
                                <label class="form-label small mb-1">Jam selesai</label>
                                <input type="time" name="jam_selesai" value="{{ $s->selesai_pada->format('H:i') }}" class="form-control form-control-sm" required {{ $s->queues_count ? 'readonly' : '' }}>
                            </div>
                            <div class="col-sm-2">
                                <label class="form-label small mb-1">Kuota</label>
                                <input type="number" name="kuota" min="{{ max(1, $s->queues_count) }}" value="{{ $s->kuota }}" class="form-control form-control-sm" required>
                            </div>
                            @if(!$s->mulai_pada->isSameDay($s->selesai_pada))<input type="hidden" name="lintas_hari" value="1">@endif
                            <div class="col-sm-4">
                                <button class="btn btn-sm btn-telkom"><i class="bi bi-save"></i> Simpan</button>
                                @if($s->queues_count)<div class="form-text">Sudah ada pasien, jam tidak bisa diubah.</div>@endif
                            </div>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty py-4"><i class="bi bi-calendar-x"></i>Belum ada sesi praktik aktif.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

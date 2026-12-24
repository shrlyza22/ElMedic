@extends('layouts.app')
@section('title', __('Jadwal Dokter'))
@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Jadwal Dokter') }}</h1>
    </div>
</div>

<div class="em-tabs mb-4" role="tablist" data-remember-tab="jadwal">
    <button type="button" class="em-tab active" id="btn-sesi" data-bs-toggle="tab" data-bs-target="#tab-sesi" role="tab" aria-controls="tab-sesi" aria-selected="true"><i class="bi bi-clock-history"></i> {{ __('Sesi Praktik') }}</button>
    <button type="button" class="em-tab" id="btn-mingguan" data-bs-toggle="tab" data-bs-target="#tab-mingguan" role="tab" aria-controls="tab-mingguan" aria-selected="false"><i class="bi bi-calendar-week"></i> {{ __('Jadwal Mingguan') }}</button>
    <button type="button" class="em-tab" id="btn-dokter" data-bs-toggle="tab" data-bs-target="#tab-dokter" role="tab" aria-controls="tab-dokter" aria-selected="false"><i class="bi bi-person-badge"></i> {{ __('Dokter') }}</button>
    <button type="button" class="em-tab" id="btn-libur" data-bs-toggle="tab" data-bs-target="#tab-libur" role="tab" aria-controls="tab-libur" aria-selected="false"><i class="bi bi-calendar-x"></i> {{ __('Hari Libur') }}</button>
</div>

<div class="tab-content">
{{-- 1. Sesi praktik harian (buka / tutup / ubah / hapus) --}}
<div class="tab-pane show active" id="tab-sesi" role="tabpanel" aria-labelledby="btn-sesi" tabindex="0">
<div class="card">
    <div class="card-header-lite">
        <h6><i class="bi bi-clock-history text-danger"></i> {{ __('Sesi Praktik') }} <span class="tag ms-1">{{ __(':jumlah sesi', ['jumlah' => $schedules->count()]) }}</span></h6>
        <form action="{{ route('resepsionis.sesi.otomatis') }}" method="POST" class="m-0">
            @csrf
            <button class="btn btn-sm btn-telkom" title="{{ __('Buat sesi dari jadwal mingguan untuk 7 hari ke depan') }}"><i class="bi bi-calendar2-range"></i> {{ __('Buat Sesi 7 Hari') }}</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>{{ __('Dokter') }}</th><th>{{ __('Tanggal & Jam') }}</th><th>{{ __('Terisi / Kuota') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Aksi') }}</th></tr></thead>
            <tbody>
            @forelse($schedules as $s)
                <tr>
                    <td class="fw-semibold">{{ $s->doctor->nama }} <span class="tag ms-1">{{ __($s->doctor->doctorProfile->jenis_poli ?? '-') }}</span></td>
                    <td>{{ $s->mulai_pada->translatedFormat('d M Y') }}, {{ $s->mulai_pada->format('H:i') }}–{{ $s->selesai_pada->format('H:i') }}</td>
                    <td>{{ $s->queues_count }} / {{ $s->kuota }}</td>
                    <td>@include('partials.status', ['status' => $s->status])</td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <button type="button" class="btn btn-sm btn-ghost" data-bs-toggle="collapse" data-bs-target="#edit-sesi-{{ $s->id }}" title="{{ __('Ubah') }}"><i class="bi bi-pencil"></i></button>
                            <form action="{{ route('resepsionis.sesi.toggle', $s->id) }}" method="POST" class="m-0">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm {{ $s->status === 'DIBUKA' ? 'btn-soft' : 'btn-telkom' }}">
                                    {{ $s->status === 'DIBUKA' ? __('Tutup Sesi') : __('Buka Sesi') }}
                                </button>
                            </form>
                            @if($s->queues_count === 0)
                                <form action="{{ route('resepsionis.sesi.destroy', $s->id) }}" method="POST" class="m-0" onsubmit="return confirm({{ Js::from(__('Hapus sesi praktik ini?')) }})">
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
                                <label class="form-label small mb-1">{{ __('Jam mulai') }}</label>
                                <input type="time" name="jam_mulai" value="{{ $s->mulai_pada->format('H:i') }}" class="form-control form-control-sm" required {{ $s->queues_count ? 'readonly' : '' }}>
                            </div>
                            <div class="col-sm-3">
                                <label class="form-label small mb-1">{{ __('Jam selesai') }}</label>
                                <input type="time" name="jam_selesai" value="{{ $s->selesai_pada->format('H:i') }}" class="form-control form-control-sm" required {{ $s->queues_count ? 'readonly' : '' }}>
                            </div>
                            <div class="col-sm-2">
                                <label class="form-label small mb-1">{{ __('Kuota') }}</label>
                                <input type="number" name="kuota" min="{{ max(1, $s->queues_count) }}" value="{{ $s->kuota }}" class="form-control form-control-sm" required>
                            </div>
                            @if(!$s->mulai_pada->isSameDay($s->selesai_pada))<input type="hidden" name="lintas_hari" value="1">@endif
                            <div class="col-sm-4">
                                <button class="btn btn-sm btn-telkom"><i class="bi bi-save"></i> {{ __('Simpan') }}</button>
                                @if($s->queues_count)<div class="form-text">{{ __('Sudah ada pasien, jam tidak bisa diubah.') }}</div>@endif
                            </div>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty py-4"><i class="bi bi-calendar-x"></i>{{ __('Belum ada sesi praktik aktif.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>

{{-- 2. Pola jadwal mingguan --}}
<div class="tab-pane" id="tab-mingguan" role="tabpanel" aria-labelledby="btn-mingguan" tabindex="0">
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header-lite"><h6>{{ __('Jadwal Mingguan Dokter') }}</h6></div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>{{ __('Dokter') }}</th><th>{{ __('Hari & Jam') }}</th><th>{{ __('Kuota') }}</th><th class="text-end">{{ __('Aksi') }}</th></tr></thead>
                    <tbody>
                    @php $ada = false; @endphp
                    @foreach($doctors as $d)
                        @foreach($d->weeklySchedules as $w)
                            @php $ada = true; @endphp
                            <tr>
                                <td class="fw-semibold">{{ $d->nama }} <span class="tag ms-1">{{ __($d->doctorProfile->jenis_poli ?? '-') }}</span></td>
                                <td>{{ __($w->hari) }}, {{ substr($w->jam_mulai, 0, 5) }}–{{ substr($w->jam_selesai, 0, 5) }} @if($w->lintas_hari)<span class="tag tag-red">{{ __('lintas hari') }}</span>@endif</td>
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
                                            <button class="btn btn-sm btn-soft text-nowrap" title="{{ __('Buka sesi untuk hari ini') }}"><i class="bi bi-play-circle"></i> {{ __('Buka Hari Ini') }}</button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-ghost" data-bs-toggle="collapse" data-bs-target="#edit-ws-{{ $w->id }}"><i class="bi bi-pencil"></i></button>
                                        <form action="{{ route('resepsionis.jadwal.destroy', $w->id) }}" method="POST" class="m-0" onsubmit="return confirm({{ Js::from(__('Hapus pola jadwal mingguan ini?')) }})">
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
                                            <label class="form-label small mb-1">{{ __('Hari') }}</label>
                                            <select name="hari" class="form-select form-select-sm" required>
                                                @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h)
                                                    <option value="{{ $h }}" {{ $w->hari === $h ? 'selected' : '' }}>{{ __($h) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">{{ __('Mulai') }}</label>
                                            <input type="time" name="jam_mulai" value="{{ substr($w->jam_mulai, 0, 5) }}" class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">{{ __('Selesai') }}</label>
                                            <input type="time" name="jam_selesai" value="{{ substr($w->jam_selesai, 0, 5) }}" class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-1">{{ __('Kuota') }}</label>
                                            <input type="number" name="kuota" min="1" value="{{ $w->kuota }}" class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-12 form-check ms-1">
                                            <input class="form-check-input" type="checkbox" name="lintas_hari" value="1" id="lintas-{{ $w->id }}" {{ $w->lintas_hari ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="lintas-{{ $w->id }}">{{ __('Sesi melewati tengah malam (lintas hari)') }}</label>
                                        </div>
                                        <div class="col-md-3">
                                            <button class="btn btn-sm btn-telkom w-100">{{ __('Simpan Pola') }}</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                    @unless($ada)
                        <tr><td colspan="4"><div class="empty py-4"><i class="bi bi-calendar2"></i>{{ __('Belum ada jadwal mingguan.') }}</div></td></tr>
                    @endunless
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header-lite"><h6><i class="bi bi-calendar-plus text-danger"></i> {{ __('Tambah Jadwal') }}</h6></div>
            <div class="card-body-lite">
                <form action="{{ route('resepsionis.jadwal.store') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-12">
                        <label class="form-label">{{ __('Dokter') }}</label>
                        <select name="doctor_id" class="form-select" required>
                            @foreach($doctors as $d)
                                <option value="{{ $d->id }}">{{ $d->nama }} ({{ __('Poli ' . ($d->doctorProfile->jenis_poli ?? '-')) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">{{ __('Hari') }}</label>
                        <select name="hari" class="form-select" required>
                            @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h)
                                <option value="{{ $h }}">{{ __($h) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">{{ __('Kuota') }}</label>
                        <input type="number" name="kuota" min="1" value="20" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">{{ __('Jam Mulai') }}</label>
                        <input type="time" name="jam_mulai" value="08:00" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">{{ __('Jam Selesai') }}</label>
                        <input type="time" name="jam_selesai" value="16:00" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ __('Tanggal Sesi') }} <small class="text-muted">{{ __('(opsional)') }}</small></label>
                        <input type="date" name="tanggal_sesi" value="{{ now()->toDateString() }}" class="form-control">
                    </div>
                    <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="lintas_hari" value="1" id="lintas">
                            <label class="form-check-label small" for="lintas">{{ __('Sesi melewati tengah malam (lintas hari)') }}</label>
                        </div>
                        <button class="btn btn-telkom"><i class="bi bi-check-lg"></i> {{ __('Simpan Jadwal') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</div>

{{-- 3. Data dokter --}}
<div class="tab-pane" id="tab-dokter" role="tabpanel" aria-labelledby="btn-dokter" tabindex="0">
<div class="card">
    <div class="card-header-lite">
        <h6><i class="bi bi-person-badge text-danger"></i> {{ __('Dokter') }}</h6>
        <span class="tag">{{ __(':jumlah dokter', ['jumlah' => $doctors->count()]) }}</span>
    </div>
    <div class="card-body-lite border-bottom">
        <form action="{{ route('resepsionis.dokter.store') }}" method="POST" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label">{{ __('Nama Dokter') }}</label>
                <input type="text" name="nama" class="form-control" placeholder="dr. Nama Dokter" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Email') }}</label>
                <input type="email" name="email" class="form-control" placeholder="dokter@telkomuniversity.ac.id" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('Poli') }}</label>
                <select name="jenis_poli" class="form-select" required>
                    <option value="UMUM">{{ __('UMUM') }}</option>
                    <option value="GIGI">{{ __('GIGI') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('Password') }} <small class="text-muted">{{ __('(opsional)') }}</small></label>
                <input type="password" name="password" class="form-control" placeholder="{{ __('Dibuat otomatis') }}" minlength="8" autocomplete="new-password">
            </div>
            <div class="col-md-2">
                <button class="btn btn-telkom w-100"><i class="bi bi-plus-lg"></i> {{ __('Tambah') }}</button>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>{{ __('Nama') }}</th><th>{{ __('Email') }}</th><th>{{ __('Poli') }}</th><th class="text-end">{{ __('Aksi') }}</th></tr></thead>
            <tbody>
            @forelse($doctors as $d)
                <tr>
                    <td class="fw-semibold">{{ $d->nama }}</td>
                    <td class="text-muted">{{ $d->email }}</td>
                    <td><span class="tag tag-red">{{ __($d->doctorProfile->jenis_poli ?? 'UMUM') }}</span></td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <button type="button" class="btn btn-sm btn-soft" data-bs-toggle="collapse" data-bs-target="#edit-doc-{{ $d->id }}">
                                <i class="bi bi-pencil"></i> {{ __('Ubah') }}
                            </button>
                            <form action="{{ route('resepsionis.dokter.destroy', $d->id) }}" method="POST" class="m-0" onsubmit="return confirm({{ Js::from(__('Hapus dokter ini beserta jadwalnya?')) }})">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-ghost text-danger"><i class="bi bi-trash"></i> {{ __('Hapus') }}</button>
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
                                <label class="form-label small mb-1">{{ __('Nama') }}</label>
                                <input type="text" name="nama" value="{{ $d->nama }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1">{{ __('Email') }}</label>
                                <input type="email" name="email" value="{{ $d->email }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-1">{{ __('Poli') }}</label>
                                <select name="jenis_poli" class="form-select form-select-sm" required>
                                    <option value="UMUM" {{ ($d->doctorProfile->jenis_poli ?? '') === 'UMUM' ? 'selected' : '' }}>{{ __('UMUM') }}</option>
                                    <option value="GIGI" {{ ($d->doctorProfile->jenis_poli ?? '') === 'GIGI' ? 'selected' : '' }}>{{ __('GIGI') }}</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-telkom w-100">{{ __('Simpan') }}</button>
                            </div>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="empty py-4"><i class="bi bi-person-x"></i>{{ __('Belum ada data dokter.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>

{{-- 4. Hari libur --}}
<div class="tab-pane" id="tab-libur" role="tabpanel" aria-labelledby="btn-libur" tabindex="0">
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header-lite"><h6>{{ __('Daftar Hari Libur') }}</h6></div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>{{ __('Tanggal') }}</th><th>{{ __('Poli') }}</th><th>{{ __('Keterangan') }}</th><th class="text-end">{{ __('Aksi') }}</th></tr></thead>
                    <tbody>
                    @forelse($holidays as $h)
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ \Carbon\Carbon::parse($h->tanggal)->translatedFormat('d M Y') }}</td>
                            <td><span class="tag tag-red">{{ __($h->jenis_poli) }}</span></td>
                            <td class="text-muted">{{ $h->keterangan }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-ghost" data-bs-toggle="collapse" data-bs-target="#edit-hl-{{ $h->id }}" title="{{ __('Ubah') }}"><i class="bi bi-pencil"></i></button>
                                    <form action="{{ route('resepsionis.holiday.destroy', $h->id) }}" method="POST" class="m-0" onsubmit="return confirm({{ Js::from(__('Hapus hari libur ini?')) }})">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-ghost text-danger" title="{{ __('Hapus') }}"><i class="bi bi-trash"></i></button>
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
                                        <label class="form-label small mb-1">{{ __('Tanggal') }}</label>
                                        <input type="date" name="tanggal" value="{{ \Carbon\Carbon::parse($h->tanggal)->toDateString() }}" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-sm-3">
                                        <label class="form-label small mb-1">{{ __('Poli') }}</label>
                                        <select name="jenis_poli" class="form-select form-select-sm" required>
                                            <option value="UMUM" {{ $h->jenis_poli === 'UMUM' ? 'selected' : '' }}>{{ __('UMUM') }}</option>
                                            <option value="GIGI" {{ $h->jenis_poli === 'GIGI' ? 'selected' : '' }}>{{ __('GIGI') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-5">
                                        <label class="form-label small mb-1">{{ __('Keterangan') }}</label>
                                        <input type="text" name="keterangan" value="{{ $h->keterangan }}" maxlength="200" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-12"><button class="btn btn-sm btn-telkom">{{ __('Simpan') }}</button></div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty py-4"><i class="bi bi-sun"></i>{{ __('Belum ada hari libur.') }}</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header-lite"><h6><i class="bi bi-calendar-x text-danger"></i> {{ __('Tambah Hari Libur') }}</h6></div>
            <div class="card-body-lite">
                <form action="{{ route('resepsionis.holiday.store') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-12">
                        <label class="form-label">{{ __('Tanggal') }}</label>
                        <input type="date" name="tanggal" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ __('Poli') }}</label>
                        <select name="jenis_poli" class="form-select" required>
                            <option value="UMUM">{{ __('UMUM') }}</option>
                            <option value="GIGI">{{ __('GIGI') }}</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ __('Keterangan') }}</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="{{ __('cth: Libur Nasional') }}" required>
                    </div>
                    <div class="col-12"><button class="btn btn-dark"><i class="bi bi-plus-lg"></i> {{ __('Tambah Libur') }}</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
</div>
</div>
@endsection

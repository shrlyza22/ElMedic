@extends('layouts.app')
@section('title', 'Beranda')
@if($activeQueue)
    @section('head')<meta http-equiv="refresh" content="30">@endsection
@endif
@section('content')
<div class="page-head">
    <div class="d-flex align-items-center gap-3">
        @if($user->foto)
            <img src="{{ asset($user->foto) }}" alt="Foto" class="em-avatar lg object-fit-cover" style="padding:0;">
        @else
            <span class="em-avatar lg">{{ strtoupper(mb_substr($user->nama, 0, 1)) }}</span>
        @endif
        <div>
            <h1>Halo, {{ explode(' ', $user->nama)[0] }}!</h1>
            <p>
                <i class="bi bi-person-vcard"></i> {{ $user->nim ?? 'NIM belum diisi' }}
                <span class="mx-1">·</span>
                <i class="bi bi-mortarboard"></i> {{ $user->prodi ?? 'Prodi belum diisi' }}
            </p>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('mahasiswa.dokter') }}" class="btn btn-telkom"><i class="bi bi-plus-lg"></i> Pesan Antrean</a>
        <a href="{{ route('mahasiswa.riwayat') }}" class="btn btn-ghost"><i class="bi bi-clock-history"></i> Riwayat & SKS</a>
    </div>
</div>

@if(!$user->nim || !$user->prodi)
<div class="card mb-4" style="border-left:4px solid var(--em-red)">
    <div class="card-body-lite">
        <div class="d-flex gap-3 align-items-start">
            <span class="stat-icon" style="background:var(--em-red-soft);color:var(--em-red)"><i class="bi bi-person-lines-fill"></i></span>
            <div class="flex-grow-1">
                <h6 class="fw-bold mb-1">Lengkapi profil dulu, yuk</h6>
                <p class="text-muted mb-3">NIM dan program studi wajib diisi sebelum kamu bisa memesan antrean.</p>
                <form action="{{ route('profil.lengkapi') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-md-4"><input type="text" name="nim" value="{{ old('nim') }}" class="form-control" placeholder="NIM (cth: 103032400086)" required></div>
                    <div class="col-md-5"><input type="text" name="prodi" value="{{ old('prodi') }}" class="form-control" placeholder="Program Studi (cth: S1 Teknologi Informasi)" required></div>
                    <div class="col-md-3"><button class="btn btn-telkom w-100">Simpan Profil</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row g-4">
    <div class="col-lg-5">
        @if($activeQueue)
            @php
                $steps = ['MENUNGGU' => 'Menunggu', 'DIPANGGIL' => 'Dipanggil', 'DIPERIKSA' => 'Diperiksa'];
                $keys = array_keys($steps);
                $idx = array_search($activeQueue->status, $keys);
            @endphp
            <div class="ticket h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="small fw-semibold" style="opacity:.85"><i class="bi bi-ticket-perforated"></i> TIKET ANTREAN AKTIF</div>
                    <span class="pill">{{ $steps[$activeQueue->status] ?? $activeQueue->status }}</span>
                </div>
                <div class="ticket-no my-3">{{ str_pad($activeQueue->nomor_urut, 3, '0', STR_PAD_LEFT) }}</div>

                @if($activeQueue->status === 'DIPANGGIL')
                    <div class="fw-semibold"><i class="bi bi-megaphone-fill"></i> Nomormu sedang dipanggil, segera menuju ruang periksa!</div>
                @else
                    <div class="fw-semibold"><i class="bi bi-hourglass-split"></i> Estimasi tunggu ± {{ $estimasi }} menit</div>
                @endif

                <div class="stepper">
                    @foreach($steps as $key => $label)
                        @php $i = array_search($key, $keys); @endphp
                        <div class="step {{ $i < $idx ? 'done' : ($i === $idx ? 'current' : '') }}">
                            <span class="dot">@if($i < $idx)<i class="bi bi-check-lg"></i>@else{{ $i + 1 }}@endif</span>
                            {{ $label }}
                        </div>
                        @if(!$loop->last)<span class="step-line {{ $i < $idx ? 'done' : '' }}"></span>@endif
                    @endforeach
                </div>

                <div class="ticket-meta row g-3">
                    <div class="col-6"><div class="lbl">Dokter</div><div class="fw-semibold">{{ $activeQueue->schedule->doctor->nama }}</div></div>
                    <div class="col-6"><div class="lbl">Poli</div><div class="fw-semibold">{{ $activeQueue->schedule->doctor->doctorProfile->jenis_poli ?? '-' }}</div></div>
                </div>
                @if($activeQueue->status === 'MENUNGGU')
                    <form action="{{ route('mahasiswa.antrean.batal', $activeQueue->id) }}" method="POST" class="mt-3" onsubmit="return confirm('Yakin ingin membatalkan nomor antrean ini?')">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-sm btn-light w-100 text-danger fw-semibold"><i class="bi bi-x-circle"></i> Batalkan Antrean</button>
                    </form>
                @endif
                <div class="small mt-3" style="opacity:.7"><i class="bi bi-arrow-repeat"></i> Halaman diperbarui otomatis tiap 30 detik</div>
            </div>
        @else
            <div class="card h-100">
                <div class="empty my-auto">
                    <i class="bi bi-ticket-perforated"></i>
                    <div class="fw-semibold text-body mb-1">Belum ada antrean aktif</div>
                    <p class="mb-3 small">Pesan nomor antrean agar tidak perlu menunggu lama di klinik.</p>
                    <a href="{{ route('mahasiswa.dokter') }}" class="btn btn-telkom btn-sm">Pesan Sekarang</a>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header-lite">
                <h6><i class="bi bi-calendar-check text-danger"></i> Sesi Praktik Buka Hari Ini</h6>
                <span class="tag">{{ now()->translatedFormat('l, d M Y') }}</span>
            </div>
            @forelse($schedules as $s)
                @php
                    $terisi = $s->queues()->whereNotIn('status', ['DIBATALKAN'])->count();
                    $pct = $s->kuota > 0 ? min(100, round($terisi / $s->kuota * 100)) : 0;
                    $fotoDokter = $s->doctor->doctorProfile->foto ?? $s->doctor->foto;
                @endphp
                <div class="d-flex align-items-center gap-3 px-4 py-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                    @if($fotoDokter)
                        <img src="{{ asset($fotoDokter) }}" alt="Foto Dokter" class="em-avatar lg object-fit-cover" style="padding:0;">
                    @else
                        <span class="em-avatar lg">{{ strtoupper(mb_substr(preg_replace('/^dr\.?\s*/i', '', $s->doctor->nama), 0, 1)) }}</span>
                    @endif
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between flex-wrap gap-1">
                            <div class="fw-semibold">{{ $s->doctor->nama }}</div>
                            <span class="tag tag-red">Poli {{ $s->doctor->doctorProfile->jenis_poli ?? '-' }}</span>
                        </div>
                        <div class="text-muted small mb-2"><i class="bi bi-clock"></i> {{ $s->mulai_pada->format('H:i') }} – {{ $s->selesai_pada->format('H:i') }}</div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1"><div class="progress-bar {{ $pct >= 80 ? 'warn' : '' }}" style="width: {{ $pct }}%"></div></div>
                            <small class="text-muted text-nowrap">{{ $terisi }}/{{ $s->kuota }} terisi</small>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty"><i class="bi bi-calendar-x"></i>Tidak ada sesi praktik yang dibuka hari ini.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
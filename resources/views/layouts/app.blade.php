<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#b71c1c">
    <title>@yield('title', 'elMedic') · Klinik Pratama TelkoMedika</title>
    @include('partials.styles')
    @yield('head')
</head>
<body class="em-app">
@php
    $u = auth()->user();
    $role = $u?->role;
    $links = match ($role) {
        'mahasiswa' => [
            ['mahasiswa.dashboard', 'bi-grid-1x2', 'Beranda'],
            ['mahasiswa.dokter', 'bi-calendar2-plus', 'Pesan Antrean'],
            ['mahasiswa.riwayat', 'bi-file-medical', 'Riwayat & SKS'],
        ],
        'resepsionis' => [
            ['resepsionis.dashboard', 'bi-people', 'Antrean'],
            ['resepsionis.jadwal', 'bi-calendar-week', 'Jadwal Dokter'],
            ['resepsionis.resep_sks', 'bi-clipboard2-check', 'Resep & SKS'],
            ['resepsionis.ulasan', 'bi-star-half', 'Ulasan'],
        ],
        'dokter' => [
            ['dokter.dashboard', 'bi-clipboard2-pulse', 'Antrean Pasien'],
            ['dokter.riwayat', 'bi-journal-check', 'Riwayat'],
        ],
        default => [],
    };
@endphp
<nav class="em-nav">
    <div class="container py-2 d-flex align-items-center justify-content-between gap-3 flex-wrap">
        <a class="em-brand" href="{{ $role ? route($role . '.dashboard') : route('login') }}">
            <span class="em-brand-mark"><i class="bi bi-heart-pulse-fill"></i></span>
            <span>elMedic<small>Klinik Pratama TelkoMedika</small></span>
        </a>

        @auth
        <div class="d-none d-lg-flex gap-1">
            @foreach($links as [$route, $icon, $label])
                <a href="{{ route($route) }}" class="em-link {{ request()->routeIs($route) ? 'active' : '' }}">
                    <i class="bi {{ $icon }}"></i> {{ __($label) }}
                </a>
            @endforeach
        </div>

        <div class="d-flex align-items-center gap-2 gap-sm-3">
            @include('partials.bahasa')
            <a href="{{ route('profil') }}" class="d-flex align-items-center gap-2 text-reset text-decoration-none" title="{{ __('Profil') }}">
                @if($u->foto_tampil)
                 <img src="{{ asset($u->foto_tampil) }}" alt="{{ __('Foto') }}" class="em-avatar object-fit-cover" style="padding:0;">
                @else
                 <span class="em-avatar">{{ strtoupper(mb_substr(preg_replace('/^drg?\.?\s*/i', '', $u->nama), 0, 1)) }}</span>
                @endif
                <div class="d-none d-sm-block lh-sm">
                    <div class="fw-semibold small">{{ \Illuminate\Support\Str::limit($u->nama, 24) }}</div>
                    <span class="role-chip">{{ __(strtoupper($u->role)) }}</span>
                </div>
            </a>
            <form action="{{ route('logout') }}" method="POST" class="m-0">
                @csrf
                <button class="btn btn-ghost btn-sm" title="{{ __('Keluar') }}"><i class="bi bi-box-arrow-right"></i><span class="d-none d-sm-inline"> {{ __('Keluar') }}</span></button>
            </form>
        </div>

        {{-- Menu mobile --}}
        <div class="d-flex d-lg-none gap-1 w-100 overflow-auto pb-1">
            @foreach($links as [$route, $icon, $label])
                <a href="{{ route($route) }}" class="em-link text-nowrap {{ request()->routeIs($route) ? 'active' : '' }}">
                    <i class="bi {{ $icon }}"></i> {{ __($label) }}
                </a>
            @endforeach
        </div>
        @endauth
    </div>
</nav>

<main class="em-main container py-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill"></i><div class="flex-grow-1">{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Tutup') }}"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i><div class="flex-grow-1">{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Tutup') }}"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert" data-error-summary>
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                @foreach($errors->getMessages() as $key => $pesan)<div data-error-key="{{ $key }}">{{ $pesan[0] }}</div>@endforeach
            </div>
        </div>
    @endif

    @yield('content')
</main>

<footer class="em-footer">
    <div class="container text-center">
        <span class="text-nowrap">© {{ date('Y') }} elMedic</span> · <span class="text-nowrap">Klinik Pratama TelkoMedika</span> · <span class="text-nowrap">Telkom University</span>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('partials.form')
@yield('scripts')
</body>
</html>

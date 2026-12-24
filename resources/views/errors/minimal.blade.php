{{-- Dipakai semua halaman error bawaan Laravel (403, 404, 419, 429, 500, 503) --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') · elMedic</title>
    @include('partials.styles')
</head>
<body>
<main class="em-main container d-grid" style="place-items:center">
    <div class="text-center py-5" style="max-width:460px">
        <span class="em-brand-mark mx-auto mb-4" style="width:56px;height:56px;font-size:1.6rem"><i class="bi bi-heart-pulse-fill"></i></span>
        <div class="fw-bold" style="font-size:4.5rem;line-height:1;color:var(--em-red)">@yield('code')</div>
        <h1 class="h4 fw-bold mt-3">@yield('message')</h1>
        <p class="text-muted mb-4">{{ trim($__env->yieldContent('code')) === '404' ? __('Halaman yang Anda cari tidak ada atau sudah dipindahkan.') : __('Silakan kembali ke beranda dan coba lagi.') }}</p>
        <a href="{{ url('/') }}" class="btn btn-telkom"><i class="bi bi-house"></i> {{ __('Kembali ke beranda') }}</a>
    </div>
</main>
</body>
</html>

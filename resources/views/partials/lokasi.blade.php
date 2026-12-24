@php
    $lokasi = 'Klinik Pratama TelkoMedika Telkom University';
    $petaEmbed = 'https://maps.google.com/maps?' . http_build_query(['q' => $lokasi, 'll' => '-6.9773433,107.630392', 'z' => 17, 'hl' => app()->getLocale(), 'output' => 'embed']);
    $petaRute = 'https://www.google.com/maps/dir/?' . http_build_query(['api' => 1, 'destination' => $lokasi]);
@endphp
<div class="card overflow-hidden mt-4" id="lokasi">
    <div class="card-header-lite">
        <h6><i class="bi bi-geo-alt-fill text-danger"></i> {{ __('Lokasi Klinik') }}</h6>
        <a href="{{ $petaRute }}" target="_blank" rel="noopener" class="btn btn-soft btn-sm"><i class="bi bi-sign-turn-right"></i> {{ __('Lihat Rute') }}</a>
    </div>
    <div class="row g-0">
        <div class="col-lg-4 card-body-lite">
            <div class="fw-bold mb-3">Klinik Pratama TelkoMedika</div>
            <div class="d-flex gap-2 mb-2"><i class="bi bi-building text-danger"></i><span>Gedung Business Center, Jl. Telekomunikasi, Telkom University</span></div>
            <div class="d-flex gap-2"><i class="bi bi-telephone text-danger"></i><a href="tel:+6281111500115">0811-1150-0115</a></div>
        </div>
        <div class="col-lg-8">
            <iframe class="em-map" src="{{ $petaEmbed }}" title="{{ __('Peta :lokasi', ['lokasi' => $lokasi]) }}" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>
</div>

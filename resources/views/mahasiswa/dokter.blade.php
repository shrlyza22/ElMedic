@extends('layouts.app')
@section('title', __('Pesan Antrean'))
@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Pesan Antrean') }}</h1>
    </div>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        <div class="poli-tabs">
            <a href="{{ route('mahasiswa.dokter') }}" class="{{ !$poli ? 'active' : '' }}">{{ __('Semua') }}</a>
            <a href="{{ route('mahasiswa.dokter', ['poli' => 'UMUM']) }}" class="{{ $poli === 'UMUM' ? 'active' : '' }}">{{ __('UMUM') }}</a>
            <a href="{{ route('mahasiswa.dokter', ['poli' => 'GIGI']) }}" class="{{ $poli === 'GIGI' ? 'active' : '' }}">{{ __('GIGI') }}</a>
        </div>
    </div>
</div>

<div class="row g-4">
    @forelse($doctors as $doc)
    @php
        $fotoDokter = $doc->doctorProfile->foto ?? $doc->foto;
        $docReviews = $reviewsByDoctor->get($doc->id, collect());
        $avgRating = $docReviews->count() > 0 ? number_format($docReviews->avg('rating'), 1) : null;
    @endphp
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header-lite">
                <div class="d-flex align-items-center gap-3">
                    @if($fotoDokter)
                        <img src="{{ asset($fotoDokter) }}" alt="{{ __('Foto Dokter') }}" class="em-avatar lg object-fit-cover" style="padding:0;">
                    @else
                        <span class="em-avatar lg">{{ strtoupper(mb_substr(preg_replace('/^dr\.?\s*/i', '', $doc->nama), 0, 1)) }}</span>
                    @endif
                    <div>
                        <h6>{{ $doc->nama }}</h6>
                        <small class="text-muted">
                            {{ __(($doc->doctorProfile->jenis_poli ?? 'UMUM') === 'GIGI' ? 'Dokter Gigi' : 'Dokter Umum') }}
                            @if($avgRating)
                                <span class="ms-2 text-warning fw-semibold">★ {{ $avgRating }}</span>
                                <span class="text-muted">{{ __('(:jumlah ulasan)', ['jumlah' => $docReviews->count()]) }}</span>
                            @else
                                <span class="ms-2 text-muted">· {{ __('Belum ada ulasan') }}</span>
                            @endif
                        </small>
                    </div>
                </div>
                <span class="tag tag-red">{{ __('Poli ' . ($doc->doctorProfile->jenis_poli ?? 'UMUM')) }}</span>
            </div>
            <div class="card-body-lite">
                @forelse($doc->schedules as $sesi)
                    @php
                        $terisi = $sesi->queues()->whereNotIn('status', ['DIBATALKAN'])->count();
                        $sisa = max(0, $sesi->kuota - $terisi);
                    @endphp
                    <form action="{{ route('mahasiswa.antrean.pesan') }}" method="POST" class="session">
                        @csrf
                        <input type="hidden" name="schedule_id" value="{{ $sesi->id }}">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                            <div>
                                <div class="fw-semibold"><i class="bi bi-calendar3 text-danger"></i> {{ $sesi->mulai_pada->translatedFormat('l, d M Y') }}</div>
                                <div class="text-muted small"><i class="bi bi-clock"></i> {{ $sesi->mulai_pada->format('H:i') }} – {{ $sesi->selesai_pada->format('H:i') }}</div>
                            </div>
                            @if($sisa > 0)
                                <span class="pill pill-success">{{ __('Sisa :jumlah kuota', ['jumlah' => $sisa]) }}</span>
                            @else
                                <span class="pill pill-danger">{{ __('Penuh') }}</span>
                            @endif
                        </div>
                        <div class="input-group">
                            <input type="text" name="keluhan_awal" maxlength="300" class="form-control" placeholder="{{ __('Tulis keluhan singkat…') }}" required {{ $sisa < 1 ? 'disabled' : '' }}>
                            <button class="btn btn-telkom" {{ $sisa < 1 ? 'disabled' : '' }}>{{ __('Pesan') }}</button>
                        </div>
                    </form>
                @empty
                    <div class="empty py-4"><i class="bi bi-calendar-x"></i><span class="small">{{ __('Belum ada sesi praktik terbuka.') }}</span></div>
                @endforelse

                @if($docReviews->isNotEmpty())
                    <div class="mt-3 pt-3 border-top">
                        <div class="section-label mb-2">{{ __('Ulasan Mahasiswa Terbaru') }}</div>
                        @foreach($docReviews->take(2) as $rev)
                            <div class="small mb-2 p-2 rounded-3" style="background:var(--em-bg)">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-semibold">{{ $rev->queue->mahasiswa->nama_samaran ?? __('Mahasiswa') }}</span>
                                    <span class="stars-static">{{ str_repeat('★', $rev->rating) }}{{ str_repeat('☆', 5 - $rev->rating) }}</span>
                                </div>
                                @if($rev->komentar)
                                    <div class="text-muted mt-1">“{{ $rev->komentar }}”</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
    @empty
    <div class="col-12"><div class="card"><div class="empty"><i class="bi bi-person-x"></i>{{ __('Tidak ada dokter untuk poli ini.') }}</div></div></div>
    @endforelse
</div>
@endsection

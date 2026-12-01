@extends('layouts.app')
@section('title', 'Pesan Antrean')
@section('content')
<div class="page-head">
    <div>
        <h1>Pesan Antrean</h1>
        <p>Pilih dokter dan sesi praktik, lalu tulis keluhan singkatmu.</p>
    </div>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        <div class="poli-tabs">
            <a href="{{ route('mahasiswa.dokter') }}" class="{{ !$poli ? 'active' : '' }}">Semua</a>
            <a href="{{ route('mahasiswa.dokter', ['poli' => 'UMUM']) }}" class="{{ $poli === 'UMUM' ? 'active' : '' }}">Umum</a>
            <a href="{{ route('mahasiswa.dokter', ['poli' => 'GIGI']) }}" class="{{ $poli === 'GIGI' ? 'active' : '' }}">Gigi</a>
        </div>
        <a href="{{ route('mahasiswa.dashboard') }}" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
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
                        <img src="{{ asset($fotoDokter) }}" alt="Foto Dokter" class="em-avatar lg object-fit-cover" style="padding:0;">
                    @else
                        <span class="em-avatar lg">{{ strtoupper(mb_substr(preg_replace('/^dr\.?\s*/i', '', $doc->nama), 0, 1)) }}</span>
                    @endif
                    <div>
                        <h6>{{ $doc->nama }}</h6>
                        <small class="text-muted">
                            Dokter {{ ($doc->doctorProfile->jenis_poli ?? 'UMUM') === 'GIGI' ? 'Gigi' : 'Umum' }}
                            @if($avgRating)
                                <span class="ms-2 text-warning fw-semibold">★ {{ $avgRating }}</span>
                                <span class="text-muted">({{ $docReviews->count() }} ulasan)</span>
                            @else
                                <span class="ms-2 text-muted">· Belum ada ulasan</span>
                            @endif
                        </small>
                    </div>
                </div>
                <span class="tag tag-red">Poli {{ $doc->doctorProfile->jenis_poli ?? 'UMUM' }}</span>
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
                                <span class="pill pill-success">Sisa {{ $sisa }} kuota</span>
                            @else
                                <span class="pill pill-danger">Penuh</span>
                            @endif
                        </div>
                        <div class="input-group">
                            <input type="text" name="keluhan_awal" maxlength="300" class="form-control" placeholder="Tulis keluhan singkat…" required {{ $sisa < 1 ? 'disabled' : '' }}>
                            <button class="btn btn-telkom" {{ $sisa < 1 ? 'disabled' : '' }}>Pesan</button>
                        </div>
                    </form>
                @empty
                    <div class="empty py-4"><i class="bi bi-calendar-x"></i><span class="small">Belum ada sesi praktik terbuka.</span></div>
                @endforelse

                @if($docReviews->isNotEmpty())
                    <div class="mt-3 pt-3 border-top">
                        <div class="section-label mb-2">Ulasan Mahasiswa Terbaru</div>
                        @foreach($docReviews->take(2) as $rev)
                            <div class="small mb-2 p-2 rounded-3" style="background:var(--em-bg)">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-semibold">{{ $rev->queue->mahasiswa->nama ?? 'Mahasiswa' }}</span>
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
    <div class="col-12"><div class="card"><div class="empty"><i class="bi bi-person-x"></i>Tidak ada dokter untuk poli ini.</div></div></div>
    @endforelse
</div>
@endsection

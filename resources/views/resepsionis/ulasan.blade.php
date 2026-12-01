@extends('layouts.app')
@section('title', 'Moderasi Ulasan')
@section('content')
<div class="page-head">
    <div>
        <h1>Moderasi Ulasan Dokter</h1>
        <p>Tampilkan atau sembunyikan ulasan mahasiswa terhadap dokter.</p>
    </div>
    <a href="{{ route('resepsionis.dashboard') }}" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="card">
    <div class="card-header-lite">
        <h6><i class="bi bi-star-half text-danger"></i> Daftar Ulasan Mahasiswa</h6>
        <span class="tag">{{ $reviews->count() }} ulasan</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Dokter</th>
                    <th>Rating</th>
                    <th>Komentar</th>
                    <th>Visibilitas</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($reviews as $rev)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $rev->queue->mahasiswa->nama ?? '-' }}</div>
                        <small class="text-muted">{{ $rev->queue->mahasiswa->nim ?? '' }}</small>
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $rev->queue->schedule->doctor->nama ?? '-' }}</div>
                        <small class="text-muted">Poli {{ $rev->queue->schedule->doctor->doctorProfile->jenis_poli ?? '-' }}</small>
                    </td>
                    <td class="stars-static text-nowrap">{{ str_repeat('★', $rev->rating) }}{{ str_repeat('☆', 5 - $rev->rating) }}</td>
                    <td class="text-muted" style="max-width:300px">{{ $rev->komentar ?: '-' }}</td>
                    <td>
                        @if($rev->status_tampil)
                            <span class="pill pill-success">Tampil</span>
                        @else
                            <span class="pill pill-neutral">Disembunyikan</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <form action="{{ route('resepsionis.ulasan.toggle', $rev->id) }}" method="POST" class="m-0">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-sm {{ $rev->status_tampil ? 'btn-soft' : 'btn-telkom' }}">
                                <i class="bi {{ $rev->status_tampil ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                {{ $rev->status_tampil ? 'Sembunyikan' : 'Tampilkan' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty py-4"><i class="bi bi-chat-square-text"></i>Belum ada ulasan mahasiswa.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

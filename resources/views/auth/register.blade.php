@extends('layouts.guest')
@section('title', 'Daftar')
@section('content')
@include('auth.partials.styles')
<div class="login-wrap">
    @include('auth.partials.brand')

    <section class="login-form">
        <div style="width:100%;max-width:440px">
            <h2 class="fw-bold mb-4">Daftar akun</h2>

            @if($errors->any())
                <div class="alert alert-danger py-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
                </div>
            @endif

            <form action="{{ route('register.post') }}" method="POST" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="nama">Nama lengkap</label>
                    <input id="nama" type="text" name="nama" value="{{ old('nama') }}" class="form-control @error('nama') is-invalid @enderror" required autofocus autocomplete="name" maxlength="120">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-5">
                        <label class="form-label" for="nim">NIM</label>
                        <input id="nim" type="text" name="nim" value="{{ old('nim') }}" class="form-control @error('nim') is-invalid @enderror" required inputmode="numeric" maxlength="20" placeholder="1030324000xx">
                    </div>
                    <div class="col-sm-7">
                        <label class="form-label" for="prodi">Program studi</label>
                        <input id="prodi" type="text" name="prodi" value="{{ old('prodi') }}" class="form-control @error('prodi') is-invalid @enderror" required maxlength="100" placeholder="S1 Teknologi Informasi">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email kampus</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="username" placeholder="nama@student.telkomuniversity.ac.id">
                    <div class="form-text">Hanya email berdomain telkomuniversity.ac.id.</div>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label" for="password">Password</label>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password" minlength="8">
                        <div class="form-text">Minimal 8 karakter.</div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="password_confirmation">Ulangi password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                    </div>
                </div>
                <button type="submit" class="btn btn-telkom btn-lg w-100">Daftar</button>
            </form>
            <p class="text-center text-muted small mt-4 mb-0">Sudah punya akun? <a href="{{ route('login') }}" class="fw-semibold">Masuk</a></p>
        </div>
    </section>
</div>
@endsection

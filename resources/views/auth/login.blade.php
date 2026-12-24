@extends('layouts.guest')
@section('title', __('Masuk'))
@section('content')
@include('auth.partials.styles')
<div class="login-wrap">
    @include('auth.partials.brand')

    <section class="login-form">
        <div style="width:100%;max-width:400px">
            <h2 class="fw-bold mb-4">{{ __('Masuk') }}</h2>

            @if($errors->any())
                <div class="alert alert-danger py-2" role="alert" data-error-summary>
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>@foreach($errors->getMessages() as $key => $pesan)<div data-error-key="{{ $key }}">{{ $pesan[0] }}</div>@endforeach</div>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">{{ __('Email SSO / Kampus') }}</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg @error('email') is-invalid @enderror" required autofocus autocomplete="username" placeholder="nama@student.telkomuniversity.ac.id">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">{{ __('Password') }}</label>
                    <div class="input-group">
                        <input id="password" type="password" name="password" class="form-control form-control-lg" required autocomplete="current-password" placeholder="••••••••" style="border-right:0">
                        <button type="button" class="btn btn-ghost" style="border-left:0;border-radius:0 12px 12px 0" onclick="const i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.firstElementChild.classList.toggle('bi-eye');this.firstElementChild.classList.toggle('bi-eye-slash')" aria-label="{{ __('Tampilkan password') }}"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small" for="remember">{{ __('Ingat saya') }}</label>
                </div>
                <button type="submit" class="btn btn-telkom btn-lg w-100 mb-3">{{ __('Masuk') }}</button>
                <div class="d-flex align-items-center gap-3 text-muted small mb-3"><hr class="flex-grow-1 m-0"> {{ __('atau') }} <hr class="flex-grow-1 m-0"></div>
                <a href="{{ route('auth.google') }}" class="btn btn-ghost btn-lg w-100">
                    <svg width="18" height="18" viewBox="0 0 48 48" class="me-2" style="margin-top:-2px"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.4-4.1 7-10.1 7-17.6z"/><path fill="#FBBC05" d="M10.5 28.7c-.5-1.5-.8-3-.8-4.7s.3-3.2.8-4.7l-7.9-6.1C.9 16.5 0 20.1 0 24s.9 7.5 2.6 10.8l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.6-5.9c-2.1 1.4-4.9 2.3-8.3 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
                    {{ __('Masuk dengan Google') }}
                </a>
            </form>
            <p class="text-center text-muted small mt-4 mb-0">{{ __('Belum punya akun?') }} <a href="{{ route('register') }}" class="fw-semibold">{{ __('Daftar') }}</a></p>
        </div>
    </section>
</div>
@endsection

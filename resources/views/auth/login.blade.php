@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<style>
    .login-wrap { min-height: 100vh; display: grid; grid-template-columns: 1.05fr 1fr; }
    .login-brand { background: linear-gradient(150deg, #8e1313 0%, #b71c1c 45%, #e53935 100%); color: #fff; padding: 3rem; display: flex; flex-direction: column; justify-content: space-between; position: relative; overflow: hidden; }
    .login-brand::before { content: ''; position: absolute; width: 420px; height: 420px; border-radius: 50%; background: rgba(255,255,255,.07); right: -140px; top: -120px; }
    .login-brand::after { content: ''; position: absolute; width: 300px; height: 300px; border-radius: 50%; background: rgba(255,255,255,.06); left: -90px; bottom: -90px; }
    .login-brand > * { position: relative; z-index: 1; }
    .feat { display: flex; gap: .85rem; align-items: flex-start; margin-bottom: 1.1rem; }
    .feat i { width: 38px; height: 38px; border-radius: 10px; background: rgba(255,255,255,.16); display: grid; place-items: center; flex-shrink: 0; }
    .login-form { display: grid; place-items: center; padding: 2rem 1.5rem; background: #fff; }
    @media (max-width: 991.98px) {
        .login-wrap { grid-template-columns: 1fr; }
        .login-brand { padding: 2rem 1.5rem; }
        .login-brand .feats { display: none; }
    }
</style>
<div class="login-wrap">
    <section class="login-brand">
        <div class="d-flex align-items-center gap-2 fw-bold fs-5">
            <span class="em-brand-mark" style="background:rgba(255,255,255,.2);box-shadow:none"><i class="bi bi-heart-pulse-fill"></i></span>
            elMedic
        </div>
        <div class="py-5">
            <h1 class="fw-bold mb-3" style="font-size:2.3rem;line-height:1.15">Berobat tanpa<br>antre panjang.</h1>
            <p class="mb-4" style="opacity:.85;max-width:420px">Pesan nomor antrean dokter, pantau estimasi waktu tunggu, dan unduh surat keterangan sakit langsung dari satu portal.</p>
            <div class="feats">
                <div class="feat"><i class="bi bi-ticket-perforated"></i><div><div class="fw-semibold">Antrean online</div><small style="opacity:.8">Pesan dari mana saja, pantau status real-time.</small></div></div>
                <div class="feat"><i class="bi bi-prescription2"></i><div><div class="fw-semibold">Resep & riwayat digital</div><small style="opacity:.8">Semua hasil pemeriksaan tersimpan rapi.</small></div></div>
                <div class="feat"><i class="bi bi-file-earmark-pdf"></i><div><div class="fw-semibold">SKS elektronik</div><small style="opacity:.8">Unduh surat sakit resmi dalam format PDF.</small></div></div>
            </div>
        </div>
        <small style="opacity:.7">Klinik Pratama TelkoMedika · Telkom University</small>
    </section>

    <section class="login-form">
        <div style="width:100%;max-width:400px">
            <h2 class="fw-bold mb-1">Selamat datang 👋</h2>
            <p class="text-muted mb-4">Masuk untuk melanjutkan ke portal elMedic.</p>

            @if($errors->any())
                <div class="alert alert-danger py-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Email SSO / Kampus</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg @error('email') is-invalid @enderror" required autofocus autocomplete="username" placeholder="nama@student.telkomuniversity.ac.id">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <input id="password" type="password" name="password" class="form-control form-control-lg" required autocomplete="current-password" placeholder="••••••••" style="border-right:0">
                        <button type="button" class="btn btn-ghost" style="border-left:0;border-radius:0 12px 12px 0" onclick="const i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.firstElementChild.classList.toggle('bi-eye');this.firstElementChild.classList.toggle('bi-eye-slash')" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small" for="remember">Ingat saya</label>
                </div>
                <button type="submit" class="btn btn-telkom btn-lg w-100 mb-3">Masuk Portal</button>
                <div class="d-flex align-items-center gap-3 text-muted small mb-3"><hr class="flex-grow-1 m-0"> atau <hr class="flex-grow-1 m-0"></div>
                <a href="{{ route('auth.google') }}" class="btn btn-ghost btn-lg w-100">
                    <svg width="18" height="18" viewBox="0 0 48 48" class="me-2" style="margin-top:-2px"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.4-4.1 7-10.1 7-17.6z"/><path fill="#FBBC05" d="M10.5 28.7c-.5-1.5-.8-3-.8-4.7s.3-3.2.8-4.7l-7.9-6.1C.9 16.5 0 20.1 0 24s.9 7.5 2.6 10.8l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.6-5.9c-2.1 1.4-4.9 2.3-8.3 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
                    Masuk dengan Google
                </a>
            </form>
        </div>
    </section>
</div>
@endsection

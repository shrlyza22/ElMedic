@extends('layouts.app')
@section('title', __('Profil'))
@section('content')
<div class="page-head">
    <div><h1>{{ __('Profil') }}</h1></div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header-lite"><h6><i class="bi bi-person text-danger"></i> {{ __('Data Akun') }}</h6></div>
            <div class="card-body-lite">
                <form action="{{ route('profil.update') }}" method="POST" class="d-flex flex-column gap-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="form-label small mb-1">{{ __('Nama lengkap') }}</label>
                        <input type="text" name="nama" value="{{ old('nama', $user->nama) }}" class="form-control" required maxlength="100">
                    </div>
                    <div>
                        <label class="form-label small mb-1">{{ __('Email') }}</label>
                        <input type="email" value="{{ $user->email }}" class="form-control" disabled>
                        <div class="form-text">{{ __('Email kampus tidak dapat diubah.') }}</div>
                    </div>
                    @if($user->role === 'mahasiswa')
                        <div class="row g-3">
                            <div class="col-sm-5">
                                <label class="form-label small mb-1">{{ __('NIM') }}</label>
                                <input type="text" name="nim" value="{{ old('nim', $user->nim) }}" class="form-control" inputmode="numeric" required>
                            </div>
                            <div class="col-sm-7">
                                <label class="form-label small mb-1">{{ __('Program studi') }}</label>
                                <input type="text" name="prodi" value="{{ old('prodi', $user->prodi) }}" class="form-control" required maxlength="100">
                            </div>
                        </div>
                    @endif
                    <div><button class="btn btn-telkom"><i class="bi bi-save"></i> {{ __('Simpan') }}</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header-lite"><h6><i class="bi bi-key text-danger"></i> {{ __('Ganti Password') }}</h6></div>
            <div class="card-body-lite">
                <form action="{{ route('profil.password') }}" method="POST" class="d-flex flex-column gap-3">
                    @csrf
                    @method('PUT')
                    @if($user->password)
                        <div>
                            <label class="form-label small mb-1">{{ __('Password lama') }}</label>
                            <input type="password" name="password_lama" class="form-control" required autocomplete="current-password">
                        </div>
                    @else
                        <div class="small text-muted">{{ __('Akun Anda dibuat lewat Google. Buat password agar bisa masuk dengan email juga.') }}</div>
                    @endif
                    <div>
                        <label class="form-label small mb-1">{{ __('Password baru') }}</label>
                        <input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                    <div>
                        <label class="form-label small mb-1">{{ __('Ulangi password baru') }}</label>
                        <input type="password" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                    <div><button class="btn btn-soft"><i class="bi bi-shield-lock"></i> {{ __('Ganti Password') }}</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

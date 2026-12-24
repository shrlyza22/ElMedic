<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller {
    private const EMAIL_KAMPUS = '/@([a-z0-9-]+\.)*telkomuniversity\.ac\.id$/i';

    public function showLogin() {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }
        return view('auth.login');
    }

    public function login(Request $request) {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return $this->redirectByRole(Auth::user());
        }

        return back()->withErrors(['email' => __('Email atau password salah.')])->withInput();
    }

    public function showRegister() {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }
        return view('auth.register');
    }

    public function register(Request $request) {
        $data = $request->validate([
            'nama' => 'required|string|max:120',
            'nim' => 'required|digits_between:8,20|unique:users,nim',
            'prodi' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', 'unique:users,email', 'regex:' . self::EMAIL_KAMPUS],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'email.regex' => __('Gunakan email kampus berdomain telkomuniversity.ac.id.'),
            'email.unique' => __('Email ini sudah terdaftar. Silakan masuk.'),
            'nim.unique' => __('NIM ini sudah terdaftar.'),
            'nim.digits_between' => __('NIM harus berupa angka (8–20 digit).'),
            'password.confirmed' => __('Konfirmasi password tidak sama.'),
        ]);

        // Registrasi publik selalu sebagai mahasiswa; akun dokter dibuat resepsionis.
        $user = User::create([
            'nama' => $data['nama'],
            'nim' => $data['nim'],
            'prodi' => $data['prodi'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'role' => 'mahasiswa',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('mahasiswa.dashboard')->with('success', __('Akun berhasil dibuat. Selamat datang di elMedic!'));
    }

    public function redirectToGoogle() {
        if (!$this->googleConfigured()) {
            return redirect()->route('login')->withErrors(['email' => __('Login Google belum diaktifkan. Silakan masuk dengan email dan password.')]);
        }
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback() {
        if (!$this->googleConfigured()) {
            return redirect()->route('login');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('login')->withErrors(['email' => __('Login Google gagal atau dibatalkan. Silakan coba lagi.')]);
        }

        if (!preg_match(self::EMAIL_KAMPUS, (string) $googleUser->getEmail())) {
            return redirect()->route('login')->withErrors(['email' => __('Gunakan akun Google kampus (telkomuniversity.ac.id).')]);
        }

        $user = User::where('google_id', $googleUser->getId())
                    ->orWhere('email', $googleUser->getEmail())
                    ->first();

        if (!$user) {
            $user = User::create([
                'nama' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'role' => 'mahasiswa'
            ]);
        }

        Auth::login($user);
        return $this->redirectByRole($user);
    }

    public function lengkapiProfil(Request $request) {
        $request->validate([
            'nim' => 'required|unique:users,nim,' . Auth::id(),
            'prodi' => 'required|string|max:100'
        ]);

        Auth::user()->update([
            'nim' => $request->nim,
            'prodi' => $request->prodi
        ]);

        return back()->with('success', __('Profil berhasil dilengkapi!'));
    }

    public function logout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    private function googleConfigured(): bool {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function redirectByRole(User $user) {
        return match ($user->role) {
            'resepsionis' => redirect()->route('resepsionis.dashboard'),
            'dokter' => redirect()->route('dokter.dashboard'),
            default => redirect()->route('mahasiswa.dashboard'),
        };
    }
}

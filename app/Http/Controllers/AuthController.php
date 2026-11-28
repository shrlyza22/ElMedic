<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller {
    public function showLogin() {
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

        return back()->withErrors(['email' => 'Email atau password salah.'])->withInput();
    }

    public function redirectToGoogle() {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback() {
        $googleUser = Socialite::driver('google')->user();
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

        return back()->with('success', 'Profil berhasil dilengkapi!');
    }

    public function logout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    private function redirectByRole(User $user) {
        return match ($user->role) {
            'resepsionis' => redirect()->route('resepsionis.dashboard'),
            'dokter' => redirect()->route('dokter.dashboard'),
            default => redirect()->route('mahasiswa.dashboard'),
        };
    }
}

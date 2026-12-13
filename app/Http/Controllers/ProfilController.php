<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfilController extends Controller {
    public function show() {
        return view('profil.show', ['user' => Auth::user()]);
    }

    public function update(Request $request) {
        $user = Auth::user();

        $rules = ['nama' => 'required|string|max:100'];
        if ($user->role === 'mahasiswa') {
            $rules['nim'] = ['required', 'digits_between:8,20', Rule::unique('users', 'nim')->ignore($user->id)];
            $rules['prodi'] = 'required|string|max:100';
        }

        $data = $request->validate($rules, [
            'nim.unique' => 'NIM ini sudah dipakai akun lain.',
            'nim.digits_between' => 'NIM harus berupa angka 8–20 digit.',
        ]);

        $user->update($data);
        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request) {
        $user = Auth::user();

        $request->validate([
            // Akun yang dibuat lewat Google belum punya password, jadi tidak perlu password lama
            'password_lama' => $user->password ? 'required|current_password' : 'nullable',
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password_lama.current_password' => 'Password lama salah.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user->update(['password' => Hash::make($request->password)]);
        $request->session()->regenerate();

        return back()->with('success', 'Password berhasil diganti.');
    }
}

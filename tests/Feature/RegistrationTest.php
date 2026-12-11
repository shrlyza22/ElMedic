<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesElmedicData;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase, CreatesElmedicData;

    private function dataValid(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Ririn Nur Aini',
            'nim' => '103032400054',
            'prodi' => 'S1 Teknologi Informasi',
            'email' => 'ririn@student.telkomuniversity.ac.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $overrides);
    }

    public function test_halaman_registrasi_bisa_dibuka_dan_ditautkan_dari_login(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Daftar akun');
        $this->get(route('login'))->assertSee(route('register'));
    }

    public function test_mahasiswa_bisa_mendaftar_dan_langsung_masuk(): void
    {
        $this->post(route('register.post'), $this->dataValid())
            ->assertRedirect(route('mahasiswa.dashboard'));

        $user = User::where('email', 'ririn@student.telkomuniversity.ac.id')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame('103032400054', $user->nim);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        // Profil sudah lengkap: boleh langsung memesan, tanpa form "Lengkapi profil"
        $this->get(route('mahasiswa.dashboard'))->assertOk()->assertDontSee('Lengkapi profil');
    }

    public function test_akun_hasil_registrasi_bisa_login_ulang(): void
    {
        $this->post(route('register.post'), $this->dataValid());
        $this->post(route('logout'));

        $this->post(route('login.post'), ['email' => 'ririn@student.telkomuniversity.ac.id', 'password' => 'rahasia123'])
            ->assertRedirect(route('mahasiswa.dashboard'));
    }

    public function test_role_tidak_bisa_dipilih_lewat_form(): void
    {
        $this->post(route('register.post'), $this->dataValid(['role' => 'resepsionis']));

        $this->assertSame('mahasiswa', User::where('nim', '103032400054')->value('role'));
    }

    public function test_email_di_luar_domain_kampus_ditolak(): void
    {
        $this->post(route('register.post'), $this->dataValid(['email' => 'ririn@gmail.com']))
            ->assertSessionHasErrors(['email' => 'Gunakan email kampus berdomain telkomuniversity.ac.id.']);

        $this->post(route('register.post'), $this->dataValid(['email' => 'ririn@telkomuniversity.ac.id.evil.com']))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_email_dan_nim_tidak_boleh_ganda(): void
    {
        $this->makeMahasiswa(['email' => 'ririn@student.telkomuniversity.ac.id', 'nim' => '103032400054']);

        $this->post(route('register.post'), $this->dataValid(['nim' => '103032499999']))
            ->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar. Silakan masuk.']);
        $this->post(route('register.post'), $this->dataValid(['email' => 'lain@student.telkomuniversity.ac.id']))
            ->assertSessionHasErrors(['nim' => 'NIM ini sudah terdaftar.']);

        $this->assertSame(1, User::count());
    }

    public function test_validasi_password_dan_nim(): void
    {
        $this->post(route('register.post'), $this->dataValid(['password_confirmation' => 'beda12345']))
            ->assertSessionHasErrors(['password' => 'Konfirmasi password tidak sama.']);
        $this->post(route('register.post'), $this->dataValid(['password' => 'pendek', 'password_confirmation' => 'pendek']))
            ->assertSessionHasErrors('password');
        $this->post(route('register.post'), $this->dataValid(['nim' => 'abc123']))
            ->assertSessionHasErrors('nim');

        $this->assertSame(0, User::count());
    }

    public function test_pengguna_yang_sudah_login_diarahkan_ke_dashboard(): void
    {
        $this->actingAs($this->makeMahasiswa())->get(route('register'))
            ->assertRedirect(route('mahasiswa.dashboard'));
    }
}

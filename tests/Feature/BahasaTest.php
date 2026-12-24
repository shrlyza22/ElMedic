<?php
namespace Tests\Feature;

use App\Models\Queue;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BahasaTest extends TestCase {
    use RefreshDatabase;

    private function user(string $role): User {
        return User::create([
            'nama' => 'Uji ' . $role, 'email' => $role . uniqid() . '@telkomuniversity.ac.id',
            'nim' => $role === 'mahasiswa' ? '1030' . random_int(10000000, 99999999) : null,
            'prodi' => 'S1 TI', 'password' => bcrypt('password123'), 'role' => $role,
        ]);
    }

    private function sesi(User $dokter, $mulai): Schedule {
        return Schedule::create(['doctor_id' => $dokter->id, 'mulai_pada' => $mulai, 'selesai_pada' => $mulai->copy()->addHours(4), 'kuota' => 10, 'status' => 'DIBUKA']);
    }

    private function antrean(User $m, Schedule $s, string $status): Queue {
        return Queue::create(['user_id' => $m->id, 'schedule_id' => $s->id, 'nomor_urut' => 1, 'sumber' => 'ONLINE', 'keluhan_awal' => 'Demam', 'status' => $status, 'waktu_daftar' => now()]);
    }

    public function test_tombol_bahasa_menyimpan_pilihan_dan_mengubah_tampilan(): void {
        $this->get(route('login'))->assertSee('Ingat saya');
        $this->from(route('login'))->get(route('bahasa', 'en'))->assertRedirect(route('login'))->assertPlainCookie('bahasa', 'en');
        $this->withUnencryptedCookie('bahasa', 'en')->get(route('login'))->assertSee('Remember me')->assertDontSee('Ingat saya');
        $this->get('/bahasa/xx')->assertNotFound();
        $this->withUnencryptedCookie('bahasa', 'xx')->get(route('login'))->assertSee('Ingat saya');
    }

    public function test_pesan_validasi_mengikuti_bahasa(): void {
        $this->post(route('register.post'), [])->assertSessionHasErrors(['nama' => 'Nama wajib diisi.', 'nim' => 'NIM wajib diisi.']);
        $this->withUnencryptedCookie('bahasa', 'en')->post(route('register.post'), [])
            ->assertSessionHasErrors(['nama' => 'The name field is required.']);
    }

    public function test_semua_teks_punya_terjemahan_inggris(): void {
        $en = json_decode(file_get_contents(lang_path('en.json')), true);
        $berkas = [base_path('bootstrap/app.php')];
        foreach ([resource_path('views'), app_path()] as $folder) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS)) as $f) {
                $berkas[] = $f->getPathname();
            }
        }
        $kurang = [];
        foreach ($berkas as $f) {
            preg_match_all("/__\('([^']+)'[,)]/", file_get_contents($f), $m);
            $kurang = array_merge($kurang, array_diff($m[1], array_keys($en)));
        }
        $this->assertSame([], array_values(array_unique($kurang)));
    }

    public function test_tiket_untuk_hari_lain_menampilkan_tanggal_dan_jam(): void {
        $m = $this->user('mahasiswa');
        $mulai = now()->addDay()->setTime(8, 0);
        $this->antrean($m, $this->sesi($this->user('dokter'), $mulai), 'MENUNGGU');
        $this->actingAs($m)->get(route('mahasiswa.dashboard'))
            ->assertSee('Datang ' . $mulai->translatedFormat('l, d M Y') . ', mulai pukul 08:00')
            ->assertSee('08:00 – 12:00')->assertDontSee('Estimasi tunggu');
    }

    public function test_isian_obat_tetap_ada_saat_pemeriksaan_gagal_disimpan(): void {
        $dokter = $this->user('dokter');
        $q = $this->antrean($this->user('mahasiswa'), $this->sesi($dokter, now()->subMinute()), 'DIPANGGIL');
        $this->actingAs($dokter)->from(route('dokter.periksa', $q))->followingRedirects()
            ->post(route('dokter.periksa.simpan', $q), [
                'keluhan' => 'Demam', 'diagnosis' => ' ', 'tindakan' => 'Istirahat',
                'obat' => [0 => ['nama_obat' => 'Paracetamol', 'dosis' => '500mg'], 2 => ['nama_obat' => 'Vitamin C']],
            ])
            ->assertSee('Diagnosis wajib diisi.')
            ->assertSee('name="obat[0][nama_obat]" value="Paracetamol"', false)
            ->assertSee('name="obat[2][nama_obat]" value="Vitamin C"', false)
            ->assertSee('let index = 3;', false);
    }
}

<?php
namespace Tests\Feature;

use App\Models\DoctorReview;
use App\Models\Queue;
use App\Models\User;
use App\Models\WeeklySchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesElmedicData;
use Tests\TestCase;

class PerbaikanMinorTest extends TestCase {
    use RefreshDatabase, CreatesElmedicData;

    public function test_nama_pengulas_disamarkan_untuk_mahasiswa_lain(): void {
        $record = $this->makeFinishedVisit($this->makeMahasiswa(['nama' => 'Alya Putri Ramadhani']), $this->makeDokter());
        DoctorReview::create(['queue_id' => $record->queue_id, 'rating' => 4, 'komentar' => 'Ramah', 'status_tampil' => true]);

        $this->actingAs($this->makeMahasiswa())->get(route('mahasiswa.dokter'))->assertSee('Alya R.')->assertDontSee('Alya Putri Ramadhani');
        $this->actingAs($this->makeUser('resepsionis'))->get(route('resepsionis.ulasan'))->assertSee('Alya Putri Ramadhani');
    }

    public function test_rating_tidak_terisi_otomatis(): void {
        $m = $this->makeMahasiswa();
        $record = $this->makeFinishedVisit($m, $this->makeDokter());
        $this->assertDoesNotMatchRegularExpression('/type="radio"[^>]*checked/', $this->actingAs($m)->get(route('mahasiswa.riwayat'))->getContent());
        $this->actingAs($m)->post(route('mahasiswa.ulasan', $record->queue_id), [])->assertSessionHasErrors(['rating' => 'Rating wajib diisi.']);
    }

    public function test_password_dokter_baru_dibuat_acak_dan_bisa_dipakai_login(): void {
        $this->actingAs($this->makeUser('resepsionis'))->post(route('resepsionis.dokter.store'), ['nama' => 'dr. Baru', 'email' => 'baru@telkomuniversity.ac.id', 'jenis_poli' => 'UMUM']);
        $dokter = User::where('email', 'baru@telkomuniversity.ac.id')->firstOrFail();
        $this->assertFalse(Hash::check('password123', $dokter->password));
        preg_match('/Password sementara: (\S+)/', session('success'), $m);
        $this->assertTrue(Hash::check($m[1], $dokter->password));
    }

    public function test_label_lintas_hari_tetap_benar_setelah_jadwal_diubah(): void {
        $w = WeeklySchedule::create(['doctor_id' => $this->makeDokter()->id, 'hari' => 'Senin', 'jam_mulai' => '22:00', 'jam_selesai' => '02:00', 'lintas_hari' => true, 'kuota' => 5]);
        $this->actingAs($this->makeUser('resepsionis'));
        $this->put(route('resepsionis.jadwal.update', $w), ['hari' => 'Selasa', 'jam_mulai' => '22:00', 'jam_selesai' => '02:00', 'kuota' => 5]);
        $this->assertTrue($w->fresh()->lintas_hari);
        $this->put(route('resepsionis.jadwal.update', $w), ['hari' => 'Selasa', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00', 'kuota' => 5]);
        $this->assertFalse($w->fresh()->lintas_hari);
    }

    public function test_antrean_aktif_dari_hari_sebelumnya_tetap_mencegah_pesanan_baru(): void {
        $dokter = $this->makeDokter();
        $m = $this->makeMahasiswa();
        $besok = $this->makeSchedule($dokter, ['mulai_pada' => now()->addDay(), 'selesai_pada' => now()->addDay()->addHours(3)]);
        $lusa = $this->makeSchedule($dokter, ['mulai_pada' => now()->addDays(2), 'selesai_pada' => now()->addDays(2)->addHours(3)]);
        $q = $this->makeQueue($m, $besok, ['waktu_daftar' => now()->subDay()]);

        $pesan = fn() => $this->actingAs($m)->post(route('mahasiswa.antrean.pesan'), ['schedule_id' => $lusa->id, 'keluhan_awal' => 'Demam']);
        $pesan()->assertSessionHas('error');
        $this->assertSame(1, Queue::count());

        // Pemeriksaan lama yang tidak pernah disimpan dokter tidak mengunci mahasiswa
        $besok->update(['mulai_pada' => now()->subDays(2), 'selesai_pada' => now()->subDays(2)->addHours(3)]);
        $q->update(['status' => 'DIPERIKSA']);
        $pesan()->assertSessionHas('success');
    }

    public function test_foto_dokter_tampil_di_header_dan_riwayat_mahasiswa(): void {
        $dokter = $this->makeDokter();
        $dokter->doctorProfile->update(['foto' => 'images/satomi.jpg']);
        $m = $this->makeMahasiswa();
        $this->makeFinishedVisit($m, $dokter);
        $this->actingAs($dokter->fresh())->get(route('dokter.dashboard'))->assertSee('images/satomi.jpg');
        $this->actingAs($m)->get(route('mahasiswa.riwayat'))->assertSee('images/satomi.jpg');
    }

    public function test_halaman_404_ikut_bahasa_dan_login_dialihkan_bila_sudah_masuk(): void {
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan')->assertSee('Kembali ke beranda');
        $this->withUnencryptedCookie('bahasa', 'en')->get('/tidak-ada')->assertNotFound()->assertSee('Back to home');
        $this->actingAs($this->makeMahasiswa())->get(route('login'))->assertRedirect(route('mahasiswa.dashboard'));
    }
}

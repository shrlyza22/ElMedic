<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\Prescription;
use App\Models\Queue;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WeeklySchedule;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\Concerns\CreatesElmedicData;
use Tests\TestCase;

class ProposalGapsTest extends TestCase
{
    use RefreshDatabase, CreatesElmedicData;

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function pola(User $dokter, string $hari, array $overrides = []): WeeklySchedule
    {
        return WeeklySchedule::create(array_merge([
            'doctor_id' => $dokter->id,
            'hari' => $hari,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '16:00:00',
            'lintas_hari' => false,
            'kuota' => 20,
        ], $overrides));
    }

    // ---------- Sesi otomatis dari pola mingguan ----------

    public function test_sesi_dibuat_sesuai_hari_pola_mingguan(): void
    {
        $this->travelTo(now()->parse('2026-12-14 07:00')); // Senin
        $dokter = $this->makeDokter();
        $this->pola($dokter, 'Senin');
        $this->pola($dokter, 'Rabu', ['jam_mulai' => '13:00:00', 'jam_selesai' => '17:00:00', 'kuota' => 10]);

        $this->assertSame(2, WeeklySchedule::buatSesi(today(), 7));

        $sesi = Schedule::orderBy('mulai_pada')->get();
        $this->assertSame('2026-12-14 08:00', $sesi[0]->mulai_pada->format('Y-m-d H:i'));
        $this->assertSame('2026-12-16 13:00', $sesi[1]->mulai_pada->format('Y-m-d H:i'));
        $this->assertSame(10, $sesi[1]->kuota);
        $this->assertSame('DIBUKA', $sesi[1]->status);
        $this->assertNotNull($sesi[1]->weekly_schedule_id);
    }

    public function test_sesi_tidak_dibuat_ganda_jika_dijalankan_ulang(): void
    {
        $this->travelTo(now()->parse('2026-12-14 07:00'));
        $this->pola($this->makeDokter(), 'Selasa');

        $this->assertSame(1, WeeklySchedule::buatSesi(today(), 7));
        $this->assertSame(0, WeeklySchedule::buatSesi(today(), 7));
        $this->assertSame(1, Schedule::count());
    }

    public function test_sesi_dilewati_pada_hari_libur_poli_dan_jam_yang_sudah_lewat(): void
    {
        $this->travelTo(now()->parse('2026-12-14 17:00')); // Senin sore: sesi 08–16 hari ini sudah lewat
        $dokter = $this->makeDokter('UMUM');
        $this->pola($dokter, 'Senin');
        $this->pola($dokter, 'Selasa');
        Holiday::create(['tanggal' => '2026-12-15', 'jenis_poli' => 'UMUM', 'keterangan' => 'Libur']);

        $this->assertSame(0, WeeklySchedule::buatSesi(today(), 2));
    }

    public function test_sesi_lintas_hari_selesai_keesokan_harinya(): void
    {
        $this->travelTo(now()->parse('2026-12-14 07:00'));
        $this->pola($this->makeDokter(), 'Senin', ['jam_mulai' => '22:00:00', 'jam_selesai' => '06:00:00', 'lintas_hari' => true]);

        WeeklySchedule::buatSesi(today(), 1);

        $this->assertSame('2026-12-15 06:00', Schedule::first()->selesai_pada->format('Y-m-d H:i'));
    }

    public function test_resepsionis_bisa_membuat_sesi_lewat_tombol(): void
    {
        $this->travelTo(now()->parse('2026-12-14 07:00'));
        $dokter = $this->makeDokter();
        foreach (WeeklySchedule::HARI as $hari) {
            $this->pola($dokter, $hari);
        }

        $this->actingAs($this->makeUser('resepsionis'))
            ->post(route('resepsionis.sesi.otomatis'))
            ->assertSessionHas('success', '7 sesi praktik dibuat untuk 7 hari ke depan.');

        $this->actingAs($this->makeMahasiswa())->post(route('resepsionis.sesi.otomatis'))->assertForbidden();
    }

    public function test_perintah_artisan_membuat_sesi(): void
    {
        $this->travelTo(now()->parse('2026-12-14 07:00'));
        $this->pola($this->makeDokter(), 'Senin');

        $this->artisan('jadwal:buat-sesi')->expectsOutput('1 sesi praktik baru dibuat.')->assertSuccessful();
    }

    // ---------- Nomor urut & konfirmasi resep ----------

    public function test_database_menolak_nomor_urut_ganda_dalam_satu_sesi(): void
    {
        $schedule = $this->makeSchedule($this->makeDokter());
        $this->makeQueue($this->makeMahasiswa(), $schedule, ['nomor_urut' => 1]);

        $this->expectException(QueryException::class);
        $this->makeQueue($this->makeMahasiswa(), $schedule, ['nomor_urut' => 1]);
    }

    public function test_resep_hanya_bisa_dikonfirmasi_saat_masih_draf(): void
    {
        $record = $this->makeFinishedVisit($this->makeMahasiswa(), $this->makeDokter());
        $rx = Prescription::create([
            'medical_record_id' => $record->id,
            'nama_obat' => 'Paracetamol', 'dosis' => '500mg', 'aturan_pakai' => '3x1',
            'status' => 'REVISI', 'catatan_revisi' => 'Dosis?', 'status_tampil' => false,
        ]);
        $resepsionis = $this->makeUser('resepsionis');

        $this->actingAs($resepsionis)->post(route('resepsionis.resep.konfirmasi', $rx))
            ->assertSessionHas('error', 'Resep sedang direvisi dokter. Tunggu dokter mengirim ulang.');
        $this->assertSame('REVISI', $rx->fresh()->status);

        $rx->update(['status' => 'DRAF']);
        $this->actingAs($resepsionis)->post(route('resepsionis.resep.konfirmasi', $rx))->assertSessionHas('success');
        $this->actingAs($resepsionis)->post(route('resepsionis.resep.konfirmasi', $rx))
            ->assertSessionHas('error', 'Resep ini sudah dikonfirmasi.');
    }

    // ---------- Login Google ----------

    public function test_tombol_google_memberi_pesan_jika_belum_dikonfigurasi(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get(route('auth.google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Login Google belum diaktifkan. Silakan masuk dengan email dan password.']);
    }

    private function fakeGoogle(string $email, string $id = 'g-123'): void
    {
        config(['services.google.client_id' => 'test-id', 'services.google.client_secret' => 'test-secret']);
        Socialite::fake('google', (new SocialiteUser)->map(['id' => $id, 'name' => 'Rahmatun Nisa', 'email' => $email]));
    }

    public function test_login_google_dengan_email_kampus_membuat_akun_mahasiswa(): void
    {
        $this->fakeGoogle('nisa@student.telkomuniversity.ac.id');

        $this->get('/auth/google/callback')->assertRedirect(route('mahasiswa.dashboard'));

        $user = User::where('email', 'nisa@student.telkomuniversity.ac.id')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame('g-123', $user->google_id);
    }

    public function test_login_google_dengan_email_non_kampus_ditolak(): void
    {
        $this->fakeGoogle('nisa@gmail.com');

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Gunakan akun Google kampus (telkomuniversity.ac.id).']);

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    // ---------- Layout ----------

    public function test_footer_dan_judul_halaman_konsisten(): void
    {
        $this->actingAs($this->makeUser('resepsionis'))
            ->get(route('resepsionis.jadwal'))
            ->assertOk()
            ->assertSee('<title>Jadwal Dokter', false)
            ->assertSee('class="em-footer"', false)
            ->assertSee('Buat Sesi 7 Hari');
    }
}

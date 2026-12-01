<?php

namespace Tests\Feature;

use App\Models\Prescription;
use App\Models\SickNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesElmedicData;
use Tests\TestCase;

/**
 * Pengujian otorisasi sesuai Bab 3.7 proposal:
 * middleware peran (setiap peran tidak dapat mengakses halaman peran lain)
 * dan Policy (mahasiswa hanya dapat mengakses rekam medis miliknya).
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase, CreatesElmedicData;

    public static function halamanPerPeran(): array
    {
        return [
            'mahasiswa' => ['mahasiswa', ['mahasiswa.dashboard', 'mahasiswa.dokter', 'mahasiswa.riwayat']],
            'resepsionis' => ['resepsionis', ['resepsionis.dashboard', 'resepsionis.jadwal', 'resepsionis.resep_sks', 'resepsionis.ulasan']],
            'dokter' => ['dokter', ['dokter.dashboard', 'dokter.riwayat']],
        ];
    }

    #[DataProvider('halamanPerPeran')]
    public function test_tamu_diarahkan_ke_login(string $peran, array $routes): void
    {
        foreach ($routes as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    #[DataProvider('halamanPerPeran')]
    public function test_pemilik_peran_bisa_membuka_halamannya(string $peran, array $routes): void
    {
        $user = $peran === 'mahasiswa' ? $this->makeMahasiswa() : ($peran === 'dokter' ? $this->makeDokter() : $this->makeUser($peran));

        foreach ($routes as $route) {
            $this->actingAs($user)->get(route($route))->assertOk();
        }
    }

    #[DataProvider('halamanPerPeran')]
    public function test_peran_lain_ditolak_membuka_halaman(string $peran, array $routes): void
    {
        $peranLain = array_diff(['mahasiswa', 'resepsionis', 'dokter'], [$peran]);

        foreach ($peranLain as $lain) {
            $user = $lain === 'dokter' ? $this->makeDokter() : $this->makeUser($lain);
            foreach ($routes as $route) {
                $this->actingAs($user)->get(route($route))->assertForbidden();
            }
        }
    }

    public function test_mahasiswa_tidak_bisa_memesan_atau_mengelola_lewat_route_peran_lain(): void
    {
        $mahasiswa = $this->makeMahasiswa();
        $dokter = $this->makeDokter();
        $schedule = $this->makeSchedule($dokter);

        $this->actingAs($mahasiswa)->post(route('resepsionis.panggil', $schedule))->assertForbidden();
        $this->actingAs($mahasiswa)->post(route('resepsionis.dokter.store'), [])->assertForbidden();
        $this->actingAs($dokter)->post(route('mahasiswa.antrean.pesan'), [])->assertForbidden();
    }

    // ---------- Policy: data milik sendiri ----------

    public function test_mahasiswa_tidak_bisa_membatalkan_antrean_orang_lain(): void
    {
        $schedule = $this->makeSchedule($this->makeDokter());
        $queue = $this->makeQueue($this->makeMahasiswa(), $schedule);

        $this->actingAs($this->makeMahasiswa())->patch(route('mahasiswa.antrean.batal', $queue))->assertForbidden();
        $this->assertSame('MENUNGGU', $queue->fresh()->status);
    }

    public function test_mahasiswa_hanya_bisa_mengulas_kunjungan_sendiri_yang_selesai(): void
    {
        $pemilik = $this->makeMahasiswa();
        $record = $this->makeFinishedVisit($pemilik, $this->makeDokter());
        $ulasan = ['rating' => 5, 'komentar' => 'Ramah'];

        $this->actingAs($this->makeMahasiswa())->post(route('mahasiswa.ulasan', $record->queue), $ulasan)->assertForbidden();
        $this->actingAs($pemilik)->post(route('mahasiswa.ulasan', $record->queue), $ulasan)->assertSessionHas('success');

        $belumSelesai = $this->makeQueue($pemilik, $this->makeSchedule($this->makeDokter()));
        $this->actingAs($pemilik)->post(route('mahasiswa.ulasan', $belumSelesai), $ulasan)->assertForbidden();
    }

    public function test_sks_hanya_bisa_diunduh_pemilik_setelah_diterbitkan(): void
    {
        $pemilik = $this->makeMahasiswa();
        $record = $this->makeFinishedVisit($pemilik, $this->makeDokter());
        $sks = SickNote::create([
            'medical_record_id' => $record->id,
            'jumlah_hari' => 2,
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDay(),
            'status' => 'DISETUJUI',
        ]);

        // Belum diterbitkan
        $this->actingAs($pemilik)->get(route('mahasiswa.sks.unduh', $sks))->assertForbidden();

        $sks->update(['status' => 'DITERBITKAN', 'tanggal_terbit' => today(), 'nomor_surat' => 'SKS/TEST/0001']);

        $this->actingAs($this->makeMahasiswa())->get(route('mahasiswa.sks.unduh', $sks))->assertForbidden();
        $this->actingAs($pemilik)->get(route('mahasiswa.sks.unduh', $sks))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_pdf_resep_hanya_untuk_pemilik_dan_resep_yang_dikonfirmasi(): void
    {
        $pemilik = $this->makeMahasiswa();
        $record = $this->makeFinishedVisit($pemilik, $this->makeDokter());
        $rx = Prescription::create([
            'medical_record_id' => $record->id,
            'nama_obat' => 'Paracetamol',
            'dosis' => '500mg',
            'aturan_pakai' => '3x1',
            'status' => 'DRAF',
            'status_tampil' => false,
        ]);

        // Masih draf: belum boleh diunduh
        $this->actingAs($pemilik)->get(route('mahasiswa.resep.unduh', $record))->assertForbidden();

        $rx->update(['status' => 'DIKONFIRMASI', 'status_tampil' => true]);

        $this->actingAs($this->makeMahasiswa())->get(route('mahasiswa.resep.unduh', $record))->assertForbidden();
        $this->actingAs($pemilik)->get(route('mahasiswa.resep.unduh', $record))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_tombol_unduh_resep_hanya_muncul_jika_ada_resep_dikonfirmasi(): void
    {
        $pemilik = $this->makeMahasiswa();
        $record = $this->makeFinishedVisit($pemilik, $this->makeDokter());
        $rx = Prescription::create([
            'medical_record_id' => $record->id,
            'nama_obat' => 'Paracetamol',
            'dosis' => '500mg',
            'aturan_pakai' => '3x1',
            'status' => 'DRAF',
            'status_tampil' => false,
        ]);

        $this->actingAs($pemilik)->get(route('mahasiswa.riwayat'))->assertDontSee('Unduh Resep');
        $rx->update(['status' => 'DIKONFIRMASI', 'status_tampil' => true]);
        $this->actingAs($pemilik)->get(route('mahasiswa.riwayat'))->assertSee('Unduh Resep');
    }

    public function test_dokter_tidak_bisa_mengubah_rekam_medis_atau_resep_dokter_lain(): void
    {
        $dokterA = $this->makeDokter();
        $dokterB = $this->makeDokter();
        $record = $this->makeFinishedVisit($this->makeMahasiswa(), $dokterA);
        $rx = Prescription::create([
            'medical_record_id' => $record->id,
            'nama_obat' => 'Paracetamol',
            'dosis' => '500mg',
            'aturan_pakai' => '3x1',
            'status' => 'DRAF',
            'status_tampil' => false,
        ]);
        $dataRekam = ['keluhan' => 'x', 'diagnosis' => 'Diubah', 'tindakan' => 'x'];
        $dataResep = ['nama_obat' => 'Amoxicillin', 'dosis' => '500mg', 'aturan_pakai' => '3x1'];

        $this->actingAs($dokterB)->put(route('dokter.rekam_medis.update', $record), $dataRekam)->assertForbidden();
        $this->actingAs($dokterB)->put(route('dokter.resep.update', $rx), $dataResep)->assertForbidden();
        $this->actingAs($dokterB)->delete(route('dokter.resep.destroy', $rx))->assertForbidden();
        $this->assertSame('ISPA', $record->fresh()->diagnosis);
        $this->assertSame('Paracetamol', $rx->fresh()->nama_obat);

        $this->actingAs($dokterA)->put(route('dokter.rekam_medis.update', $record), $dataRekam)->assertSessionHas('success');
        $this->assertSame('Diubah', $record->fresh()->diagnosis);
    }
}

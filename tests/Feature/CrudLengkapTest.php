<?php

namespace Tests\Feature;

use App\Models\DoctorReview;
use App\Models\SickNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesElmedicData;
use Tests\TestCase;

class CrudLengkapTest extends TestCase
{
    use RefreshDatabase, CreatesElmedicData;

    public function test_profil_bisa_diubah_dan_ganti_password(): void
    {
        $m = $this->makeMahasiswa();
        $this->actingAs($m)->get(route('profil'))->assertOk()->assertSee('Ganti Password');

        $this->actingAs($m)->put(route('profil.update'), ['nama' => 'Nama Baru', 'nim' => '1234567890', 'prodi' => 'S1 Informatika'])
            ->assertSessionHas('success');
        $this->assertSame('Nama Baru', $m->fresh()->nama);

        $this->actingAs($m)->put(route('profil.password'), ['password_lama' => 'salah', 'password' => 'passwordbaru', 'password_confirmation' => 'passwordbaru'])
            ->assertSessionHasErrors('password_lama');
        $this->actingAs($m)->put(route('profil.password'), ['password_lama' => 'password123', 'password' => 'passwordbaru', 'password_confirmation' => 'passwordbaru'])
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('passwordbaru', $m->fresh()->password));
    }

    public function test_dokter_tambah_obat_dan_batalkan_sks_dari_riwayat(): void
    {
        $dokter = $this->makeDokter();
        $record = $this->makeFinishedVisit($this->makeMahasiswa(), $dokter);

        $this->actingAs($this->makeDokter())->post(route('dokter.resep.store', $record), ['nama_obat' => 'X', 'dosis' => '1', 'aturan_pakai' => '1'])->assertForbidden();
        $this->actingAs($dokter)->post(route('dokter.resep.store', $record), ['nama_obat' => 'Paracetamol', 'dosis' => '500mg', 'aturan_pakai' => '3x1'])
            ->assertSessionHas('success');
        $this->assertSame('DRAF', $record->prescriptions()->where('nama_obat', 'Paracetamol')->first()->status);

        $this->actingAs($dokter)->post(route('dokter.sks.ajukan', $record), ['jumlah_hari_sks' => 2]);
        $this->actingAs($dokter)->delete(route('dokter.sks.batal', $record))->assertSessionHas('success');
        $this->assertSame(0, SickNote::count());
    }

    public function test_resepsionis_ubah_sesi_dengan_aturan_kuota_dan_jam(): void
    {
        $r = $this->makeUser('resepsionis');
        $sesi = $this->makeSchedule($this->makeDokter(), ['mulai_pada' => today()->setTime(8, 0), 'selesai_pada' => today()->setTime(23, 0), 'kuota' => 10]);

        $this->actingAs($r)->put(route('resepsionis.sesi.update', $sesi), ['jam_mulai' => '09:00', 'jam_selesai' => '23:30', 'kuota' => 12])
            ->assertSessionHas('success');
        $this->assertSame('09:00', $sesi->fresh()->mulai_pada->format('H:i'));

        $this->makeQueue($this->makeMahasiswa(), $sesi);
        $this->makeQueue($this->makeMahasiswa(), $sesi);
        $this->actingAs($r)->put(route('resepsionis.sesi.update', $sesi), ['jam_mulai' => '09:00', 'jam_selesai' => '23:30', 'kuota' => 1])
            ->assertSessionHas('error');
        $this->actingAs($r)->put(route('resepsionis.sesi.update', $sesi), ['jam_mulai' => '10:00', 'jam_selesai' => '23:30', 'kuota' => 12])
            ->assertSessionHas('error');
        $this->actingAs($r)->put(route('resepsionis.sesi.update', $sesi), ['jam_mulai' => '09:00', 'jam_selesai' => '23:30', 'kuota' => 5])
            ->assertSessionHas('success');
        $this->assertSame(5, (int) $sesi->fresh()->kuota);
    }

    public function test_ulasan_bisa_diubah_dihapus_dan_tidak_lolos_moderasi(): void
    {
        $m = $this->makeMahasiswa();
        $queue = $this->makeFinishedVisit($m, $this->makeDokter())->queue;

        $this->actingAs($m)->post(route('mahasiswa.ulasan', $queue), ['rating' => 1, 'komentar' => 'kasar']);
        DoctorReview::first()->update(['status_tampil' => false]); // disembunyikan resepsionis

        $this->actingAs($m)->post(route('mahasiswa.ulasan', $queue), ['rating' => 2, 'komentar' => 'diedit'])->assertSessionHas('success');
        $rev = DoctorReview::first();
        $this->assertSame(2, (int) $rev->rating);
        $this->assertFalse((bool) $rev->status_tampil);

        $this->actingAs($m)->delete(route('mahasiswa.ulasan.hapus', $queue))->assertSessionHas('success');
        $this->assertSame(0, DoctorReview::count());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\Queue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesElmedicData;
use Tests\TestCase;

/**
 * Pengujian logika antrean sesuai Bab 3.7 proposal:
 * nomor urut tidak ganda, estimasi sesuai jumlah antrean,
 * dan pemesanan ditolak saat kuota penuh atau pada hari libur.
 */
class QueueLogicTest extends TestCase
{
    use RefreshDatabase, CreatesElmedicData;

    private function pesan($mahasiswa, $schedule)
    {
        return $this->actingAs($mahasiswa)->post(route('mahasiswa.antrean.pesan'), [
            'schedule_id' => $schedule->id,
            'keluhan_awal' => 'Demam sejak kemarin',
        ]);
    }

    public function test_nomor_urut_berurutan_dan_tidak_ganda_untuk_online_dan_walk_in(): void
    {
        $dokter = $this->makeDokter();
        $schedule = $this->makeSchedule($dokter);
        [$m1, $m2, $m3] = [$this->makeMahasiswa(), $this->makeMahasiswa(), $this->makeMahasiswa()];

        $this->pesan($m1, $schedule)->assertRedirect(route('mahasiswa.dashboard'));
        $this->pesan($m2, $schedule)->assertRedirect(route('mahasiswa.dashboard'));

        $this->actingAs($this->makeUser('resepsionis'))->post(route('resepsionis.walkin'), [
            'nim' => $m3->nim,
            'schedule_id' => $schedule->id,
            'keluhan_awal' => 'Sakit gigi',
        ])->assertSessionHas('success');

        $nomor = Queue::where('schedule_id', $schedule->id)->orderBy('id')->pluck('nomor_urut')->all();
        $this->assertSame([1, 2, 3], $nomor);
        $this->assertSame('WALK_IN', Queue::where('user_id', $m3->id)->value('sumber'));
    }

    public function test_nomor_urut_tidak_dipakai_ulang_setelah_antrean_dibatalkan(): void
    {
        $dokter = $this->makeDokter();
        $schedule = $this->makeSchedule($dokter);
        $m1 = $this->makeMahasiswa();
        $m2 = $this->makeMahasiswa();

        $this->pesan($m1, $schedule);
        $this->pesan($m2, $schedule);
        $q2 = Queue::where('user_id', $m2->id)->firstOrFail();
        $this->actingAs($m2)->patch(route('mahasiswa.antrean.batal', $q2));

        $m3 = $this->makeMahasiswa();
        $this->pesan($m3, $schedule)->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertSame(3, Queue::where('user_id', $m3->id)->value('nomor_urut'));
        $nomor = Queue::where('schedule_id', $schedule->id)->pluck('nomor_urut');
        $this->assertSame($nomor->count(), $nomor->unique()->count());
    }

    public function test_estimasi_sama_dengan_jumlah_antrean_di_depan_kali_durasi_default(): void
    {
        $dokter = $this->makeDokter();
        $schedule = $this->makeSchedule($dokter);

        $q1 = $this->makeQueue($this->makeMahasiswa(), $schedule);
        $q2 = $this->makeQueue($this->makeMahasiswa(), $schedule);
        $q3 = $this->makeQueue($this->makeMahasiswa(), $schedule);

        // Belum ada riwayat pemeriksaan: rata-rata default 10 menit
        $this->assertSame(0, $q1->hitungEstimasi());
        $this->assertSame(10, $q2->hitungEstimasi());
        $this->assertSame(20, $q3->hitungEstimasi());

        // Antrean yang dibatalkan tidak lagi dihitung di depan
        $q1->update(['status' => 'DIBATALKAN']);
        $this->assertSame(10, $q3->fresh()->hitungEstimasi());
    }

    public function test_estimasi_memakai_rata_rata_durasi_periksa_dokter(): void
    {
        $dokter = $this->makeDokter();

        // Riwayat: dua pemeriksaan selesai, 20 dan 30 menit -> rata-rata 25 menit
        $riwayat = $this->makeSchedule($dokter, ['mulai_pada' => now()->subDay()->setTime(8, 0), 'selesai_pada' => now()->subDay()->setTime(16, 0)]);
        foreach ([20, 30] as $menit) {
            $mulai = now()->subDay()->setTime(9, 0);
            $this->makeQueue($this->makeMahasiswa(), $riwayat, [
                'status' => 'SELESAI',
                'waktu_mulai_periksa' => $mulai,
                'waktu_selesai_periksa' => $mulai->copy()->addMinutes($menit),
            ]);
        }

        $schedule = $this->makeSchedule($dokter);
        $this->makeQueue($this->makeMahasiswa(), $schedule);
        $this->makeQueue($this->makeMahasiswa(), $schedule);
        $q3 = $this->makeQueue($this->makeMahasiswa(), $schedule);

        $this->assertSame(2 * 25, $q3->hitungEstimasi());
    }

    public function test_pemesanan_ditolak_saat_kuota_penuh(): void
    {
        $dokter = $this->makeDokter();
        $schedule = $this->makeSchedule($dokter, ['kuota' => 1]);

        $this->pesan($this->makeMahasiswa(), $schedule)->assertRedirect(route('mahasiswa.dashboard'));
        $this->pesan($this->makeMahasiswa(), $schedule)
            ->assertSessionHas('error', 'Kuota sesi sudah penuh atau ditutup.');

        $this->assertSame(1, Queue::where('schedule_id', $schedule->id)->count());
    }

    public function test_walk_in_juga_ditolak_saat_kuota_penuh(): void
    {
        $dokter = $this->makeDokter();
        $schedule = $this->makeSchedule($dokter, ['kuota' => 1]);
        $this->makeQueue($this->makeMahasiswa(), $schedule);

        $this->actingAs($this->makeUser('resepsionis'))->post(route('resepsionis.walkin'), [
            'nim' => $this->makeMahasiswa()->nim,
            'schedule_id' => $schedule->id,
            'keluhan_awal' => 'Pusing',
        ])->assertSessionHas('error', 'Kuota sesi penuh atau ditutup.');

        $this->assertSame(1, Queue::where('schedule_id', $schedule->id)->count());
    }

    public function test_antrean_dibatalkan_tidak_memakan_kuota(): void
    {
        $dokter = $this->makeDokter();
        $schedule = $this->makeSchedule($dokter, ['kuota' => 1]);
        $this->makeQueue($this->makeMahasiswa(), $schedule, ['status' => 'DIBATALKAN']);

        $this->pesan($this->makeMahasiswa(), $schedule)->assertRedirect(route('mahasiswa.dashboard'));
    }

    public function test_pemesanan_ditolak_pada_hari_libur_poli(): void
    {
        $dokter = $this->makeDokter('UMUM');
        $schedule = $this->makeSchedule($dokter);
        Holiday::create(['tanggal' => today()->toDateString(), 'jenis_poli' => 'UMUM', 'keterangan' => 'Libur nasional']);

        $this->pesan($this->makeMahasiswa(), $schedule)
            ->assertSessionHas('error', 'Jadwal jatuh pada hari libur poli.');

        $this->assertSame(0, Queue::count());
    }

    public function test_libur_poli_lain_tidak_memblokir_pemesanan(): void
    {
        $dokter = $this->makeDokter('UMUM');
        $schedule = $this->makeSchedule($dokter);
        Holiday::create(['tanggal' => today()->toDateString(), 'jenis_poli' => 'GIGI', 'keterangan' => 'Poli gigi tutup']);

        $this->pesan($this->makeMahasiswa(), $schedule)->assertRedirect(route('mahasiswa.dashboard'));
    }

    public function test_pemesanan_ditolak_pada_sesi_yang_ditutup(): void
    {
        $dokter = $this->makeDokter();
        $schedule = $this->makeSchedule($dokter, ['status' => 'DITUTUP']);

        $this->pesan($this->makeMahasiswa(), $schedule)
            ->assertSessionHas('error', 'Kuota sesi sudah penuh atau ditutup.');
    }

    public function test_mahasiswa_tidak_bisa_punya_dua_antrean_aktif_di_hari_yang_sama(): void
    {
        $dokter = $this->makeDokter();
        $mahasiswa = $this->makeMahasiswa();

        $this->pesan($mahasiswa, $this->makeSchedule($dokter))->assertRedirect(route('mahasiswa.dashboard'));
        $this->pesan($mahasiswa, $this->makeSchedule($dokter))
            ->assertSessionHas('error', 'Anda masih memiliki antrean aktif. Selesaikan atau batalkan dulu sebelum memesan lagi.');
    }
}

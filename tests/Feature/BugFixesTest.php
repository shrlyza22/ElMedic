<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\Queue;
use App\Models\Schedule;
use App\Models\SickNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesElmedicData;
use Tests\TestCase;

class BugFixesTest extends TestCase
{
    use RefreshDatabase, CreatesElmedicData;

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    // ---------- Zona waktu & bahasa ----------

    public function test_aplikasi_memakai_waktu_wib_dan_bahasa_indonesia(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Jumat', now()->parse('2026-12-11')->translatedFormat('l'));

        // 17:30 WIB = 10:30 UTC: sesi 08:00–16:00 WIB harus sudah berakhir
        $this->travelTo(now()->parse('2026-12-11 10:30:00', 'UTC'));
        $sesi = $this->makeSchedule($this->makeDokter(), ['mulai_pada' => '2026-12-11 08:00', 'selesai_pada' => '2026-12-11 16:00']);
        $this->assertTrue($sesi->sudahBerakhir());
    }

    // ---------- Antrean yang tertinggal setelah sesi selesai ----------

    public function test_antrean_sesi_lewat_ditandai_tidak_hadir_dan_tidak_memblokir(): void
    {
        $mahasiswa = $this->makeMahasiswa();
        $dokter = $this->makeDokter();
        $lama = $this->makeSchedule($dokter, ['mulai_pada' => now()->subHours(5), 'selesai_pada' => now()->subHours(2)]);
        $baruSaja = $this->makeSchedule($dokter, ['mulai_pada' => now()->subHours(3), 'selesai_pada' => now()->subMinutes(10)]);
        $tertinggal = $this->makeQueue($mahasiswa, $lama, ['status' => 'MENUNGGU']);
        $dalamToleransi = $this->makeQueue($this->makeMahasiswa(), $baruSaja, ['status' => 'DIPANGGIL']);

        $this->actingAs($mahasiswa)->get(route('mahasiswa.dashboard'))->assertOk()->assertDontSee('Batalkan Antrean');

        $this->assertSame('TIDAK_HADIR', $tertinggal->fresh()->status);
        $this->assertSame('DIPANGGIL', $dalamToleransi->fresh()->status);

        $sesiBuka = $this->makeSchedule($dokter);
        $this->actingAs($mahasiswa)->post(route('mahasiswa.antrean.pesan'), [
            'schedule_id' => $sesiBuka->id, 'keluhan_awal' => 'Pusing',
        ])->assertSessionHas('success');
    }

    // ---------- Sesi yang sudah berakhir ----------

    public function test_mahasiswa_tidak_bisa_memesan_sesi_yang_sudah_berakhir(): void
    {
        $this->travelTo(now()->parse('2026-12-14 17:00'));
        $dokter = $this->makeDokter();
        $lewat = $this->makeSchedule($dokter, ['mulai_pada' => '2026-12-14 08:00', 'selesai_pada' => '2026-12-14 16:00']);

        $this->actingAs($this->makeMahasiswa())->post(route('mahasiswa.antrean.pesan'), [
            'schedule_id' => $lewat->id,
            'keluhan_awal' => 'Demam',
        ])->assertSessionHas('error', 'Sesi ini sudah berakhir. Pilih sesi lain.');

        $this->assertSame(0, Queue::count());
    }

    public function test_walk_in_ditolak_pada_sesi_yang_sudah_berakhir(): void
    {
        $this->travelTo(now()->parse('2026-12-14 17:00'));
        $lewat = $this->makeSchedule($this->makeDokter(), ['mulai_pada' => '2026-12-14 08:00', 'selesai_pada' => '2026-12-14 16:00']);

        $this->actingAs($this->makeUser('resepsionis'))->post(route('resepsionis.walkin'), [
            'nim' => $this->makeMahasiswa()->nim,
            'schedule_id' => $lewat->id,
            'keluhan_awal' => 'Pusing',
        ])->assertSessionHas('error', 'Sesi ini sudah berakhir. Pilih sesi lain.');
    }

    public function test_sesi_yang_sudah_berakhir_tidak_ditampilkan_ke_mahasiswa(): void
    {
        $this->travelTo(now()->parse('2026-12-14 17:00'));
        $dokter = $this->makeDokter();
        $this->makeSchedule($dokter, ['mulai_pada' => '2026-12-14 08:00', 'selesai_pada' => '2026-12-14 16:00', 'kuota' => 11]);
        $this->makeSchedule($dokter, ['mulai_pada' => '2026-12-14 16:30', 'selesai_pada' => '2026-12-14 20:00', 'kuota' => 22]);
        $mahasiswa = $this->makeMahasiswa();

        $this->actingAs($mahasiswa)->get(route('mahasiswa.dashboard'))
            ->assertSee('16:30')->assertDontSee('08:00 – 16:00');
        $this->actingAs($mahasiswa)->get(route('mahasiswa.dokter'))
            ->assertSee('16:30')->assertDontSee('08:00 – 16:00');
    }

    // ---------- Nomor surat SKS ----------

    private function sksDisetujui(): SickNote
    {
        $record = $this->makeFinishedVisit($this->makeMahasiswa(), $this->makeDokter());

        return SickNote::create([
            'medical_record_id' => $record->id,
            'jumlah_hari' => 1,
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today(),
            'status' => 'DISETUJUI',
        ]);
    }

    public function test_nomor_sks_tidak_ganda_walau_urutan_terbit_berbeda_dari_urutan_dibuat(): void
    {
        $this->travelTo(now()->parse('2026-12-14 09:00'));
        $a = $this->sksDisetujui();
        $b = $this->sksDisetujui();
        $resepsionis = $this->makeUser('resepsionis');

        // B diterbitkan lebih dulu daripada A
        $this->actingAs($resepsionis)->post(route('resepsionis.sks.terbitkan', $b));
        $this->actingAs($resepsionis)->post(route('resepsionis.sks.terbitkan', $a));

        $this->assertSame('SKS/2026/12/0001', $b->fresh()->nomor_surat);
        $this->assertSame('SKS/2026/12/0002', $a->fresh()->nomor_surat);
    }

    public function test_nomor_sks_mulai_dari_satu_lagi_di_bulan_baru(): void
    {
        $this->travelTo(now()->parse('2026-12-31 09:00'));
        $des = $this->sksDisetujui();
        $resepsionis = $this->makeUser('resepsionis');
        $this->actingAs($resepsionis)->post(route('resepsionis.sks.terbitkan', $des));

        $this->travelTo(now()->parse('2027-01-02 09:00'));
        $jan = $this->sksDisetujui();
        $this->actingAs($resepsionis)->post(route('resepsionis.sks.terbitkan', $jan));

        $this->assertSame('SKS/2026/12/0001', $des->fresh()->nomor_surat);
        $this->assertSame('SKS/2027/01/0001', $jan->fresh()->nomor_surat);
    }

    // ---------- SKS tidak terbuang & bisa diajukan belakangan ----------

    public function test_sks_tersimpan_walau_hanya_jumlah_hari_yang_diisi(): void
    {
        $dokter = $this->makeDokter();
        $queue = $this->makeQueue($this->makeMahasiswa(), $this->makeSchedule($dokter), ['status' => 'DIPANGGIL']);

        $this->actingAs($dokter)->post(route('dokter.periksa.simpan', $queue), [
            'keluhan' => 'Demam', 'diagnosis' => 'ISPA', 'tindakan' => 'Istirahat',
            'jumlah_hari_sks' => 2,
        ])->assertRedirect(route('dokter.dashboard'));

        $sks = SickNote::firstOrFail();
        $this->assertSame('DISETUJUI', $sks->status);
        $this->assertSame(today()->toDateString(), substr((string) $sks->tanggal_mulai, 0, 10));
        $this->assertSame(today()->addDay()->toDateString(), substr((string) $sks->tanggal_selesai, 0, 10));
    }

    public function test_alur_sks_diajukan_belakangan_sampai_bisa_diunduh(): void
    {
        $dokter = $this->makeDokter();
        $mahasiswa = $this->makeMahasiswa();
        $record = $this->makeFinishedVisit($mahasiswa, $dokter); // selesai tanpa SKS

        // Dokter lain tidak boleh
        $this->actingAs($this->makeDokter())->post(route('dokter.sks.ajukan', $record), ['jumlah_hari_sks' => 2])->assertForbidden();

        // Dokter pemeriksa mengajukan dari halaman riwayat
        $this->actingAs($dokter)->get(route('dokter.riwayat'))->assertSee('Ajukan SKS');
        $this->actingAs($dokter)->post(route('dokter.sks.ajukan', $record), ['jumlah_hari_sks' => 3])
            ->assertSessionHas('success');
        $sks = $record->fresh()->sickNote;
        $this->assertSame('DISETUJUI', $sks->status);

        // Belum terbit: mahasiswa belum bisa unduh, riwayat menampilkan status menunggu
        $this->actingAs($mahasiswa)->get(route('mahasiswa.riwayat'))->assertSee('SKS menunggu diterbitkan');
        $this->actingAs($mahasiswa)->get(route('mahasiswa.sks.unduh', $sks))->assertForbidden();

        // Resepsionis menerbitkan, mahasiswa bisa unduh
        $this->actingAs($this->makeUser('resepsionis'))->post(route('resepsionis.sks.terbitkan', $sks))->assertSessionHas('success');
        $this->actingAs($mahasiswa)->get(route('mahasiswa.riwayat'))->assertSee('Unduh SKS');
        $this->actingAs($mahasiswa)->get(route('mahasiswa.sks.unduh', $sks))
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        // Sudah terbit: dokter tidak bisa mengubah lagi
        $this->actingAs($dokter)->post(route('dokter.sks.ajukan', $record), ['jumlah_hari_sks' => 5])
            ->assertSessionHas('error', 'SKS sudah diterbitkan dan tidak dapat diubah.');
        $this->assertSame(3, (int) $sks->fresh()->jumlah_hari);
    }

    // ---------- Sesi ganda & edit hari libur ----------

    public function test_sesi_yang_sama_tidak_bisa_dibuka_dua_kali(): void
    {
        $dokter = $this->makeDokter();
        $data = [
            'doctor_id' => $dokter->id,
            'tanggal_sesi' => today()->addDay()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '16:00',
            'kuota' => 20,
        ];
        $resepsionis = $this->makeUser('resepsionis');

        $this->actingAs($resepsionis)->post(route('resepsionis.sesi.store'), $data)->assertSessionHas('success');
        $this->actingAs($resepsionis)->post(route('resepsionis.sesi.store'), $data)
            ->assertSessionHas('error', 'Sesi dokter ini pada tanggal dan jam tersebut sudah ada.');

        $this->assertSame(1, Schedule::count());
    }

    public function test_resepsionis_bisa_mengubah_hari_libur(): void
    {
        $holiday = Holiday::create(['tanggal' => '2026-12-25', 'jenis_poli' => 'UMUM', 'keterangan' => 'Natal']);

        $this->actingAs($this->makeUser('resepsionis'))->put(route('resepsionis.holiday.update', $holiday), [
            'tanggal' => '2026-12-26',
            'jenis_poli' => 'GIGI',
            'keterangan' => 'Cuti bersama',
        ])->assertSessionHas('success', 'Hari libur berhasil diperbarui.');

        $holiday->refresh();
        $this->assertSame('2026-12-26', substr((string) $holiday->tanggal, 0, 10));
        $this->assertSame('GIGI', $holiday->jenis_poli);
        $this->assertSame('Cuti bersama', $holiday->keterangan);

        $this->actingAs($this->makeMahasiswa())->put(route('resepsionis.holiday.update', $holiday), [])->assertForbidden();
    }
}

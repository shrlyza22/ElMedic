<?php

namespace Tests\Feature;

use App\Models\DoctorProfile;
use App\Models\DoctorReview;
use App\Models\Holiday;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\Queue;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WeeklySchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CrudTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, array $overrides = []): User
    {
        return User::create(array_merge([
            'nama' => ucfirst($role) . ' Test',
            'email' => $role . uniqid() . '@telkomuniversity.ac.id',
            'password' => Hash::make('password123'),
            'role' => $role,
        ], $overrides));
    }

    public function test_resepsionis_can_crud_dokter_jadwal_sesi_and_holiday(): void
    {
        $resepsionis = $this->makeUser('resepsionis');
        $this->actingAs($resepsionis);

        // Create doctor
        $this->post(route('resepsionis.dokter.store'), [
            'nama' => 'dr. Baru',
            'email' => 'drbaru@telkomuniversity.ac.id',
            'jenis_poli' => 'GIGI',
        ])->assertRedirect();

        $doctor = User::where('email', 'drbaru@telkomuniversity.ac.id')->firstOrFail();
        $this->assertEquals('dokter', $doctor->role);
        $this->assertEquals('GIGI', $doctor->doctorProfile->jenis_poli);

        // Update doctor
        $this->put(route('resepsionis.dokter.update', $doctor), [
            'nama' => 'dr. Baru Edit',
            'email' => 'drbaru@telkomuniversity.ac.id',
            'jenis_poli' => 'UMUM',
        ])->assertRedirect();
        $this->assertEquals('UMUM', $doctor->fresh()->doctorProfile->jenis_poli);

        // Create weekly schedule + session
        $this->post(route('resepsionis.jadwal.store'), [
            'doctor_id' => $doctor->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'kuota' => 15,
            'tanggal_sesi' => now()->toDateString(),
        ])->assertRedirect();

        $ws = WeeklySchedule::where('doctor_id', $doctor->id)->firstOrFail();
        $schedule = Schedule::where('weekly_schedule_id', $ws->id)->firstOrFail();

        // Update weekly schedule
        $this->put(route('resepsionis.jadwal.update', $ws), [
            'hari' => 'Selasa',
            'jam_mulai' => '09:00',
            'jam_selesai' => '13:00',
            'kuota' => 25,
        ])->assertRedirect();
        $this->assertEquals('Selasa', $ws->fresh()->hari);
        $this->assertEquals(25, $ws->fresh()->kuota);

        // Toggle session & delete session
        $this->patch(route('resepsionis.sesi.toggle', $schedule))->assertRedirect();
        $this->assertEquals('DITUTUP', $schedule->fresh()->status);

        $this->delete(route('resepsionis.sesi.destroy', $schedule))->assertRedirect();
        $this->assertDatabaseMissing('schedules', ['id' => $schedule->id]);

        // Holiday create & delete
        $this->post(route('resepsionis.holiday.store'), [
            'tanggal' => now()->addDays(2)->toDateString(),
            'jenis_poli' => 'UMUM',
            'keterangan' => 'Libur Kampus',
        ])->assertRedirect();
        $holiday = Holiday::firstOrFail();
        $this->delete(route('resepsionis.holiday.destroy', $holiday))->assertRedirect();
        $this->assertDatabaseMissing('holidays', ['id' => $holiday->id]);

        // Delete weekly schedule & doctor
        $this->delete(route('resepsionis.jadwal.destroy', $ws))->assertRedirect();
        $this->assertDatabaseMissing('weekly_schedules', ['id' => $ws->id]);

        $this->delete(route('resepsionis.dokter.destroy', $doctor))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $doctor->id]);
    }

    public function test_prescription_revision_multi_drug_diagnosis_update_and_review_moderation(): void
    {
        $resepsionis = $this->makeUser('resepsionis');
        $dokterA = $this->makeUser('dokter');
        DoctorProfile::create(['user_id' => $dokterA->id, 'jenis_poli' => 'UMUM']);
        $dokterB = $this->makeUser('dokter');
        DoctorProfile::create(['user_id' => $dokterB->id, 'jenis_poli' => 'UMUM']);

        $mahasiswa = $this->makeUser('mahasiswa', [
            'nim' => '103032400036',
            'prodi' => 'S1 Teknologi Informasi',
        ]);

        $schedule = Schedule::create([
            'doctor_id' => $dokterA->id,
            'mulai_pada' => now()->setTime(8, 0),
            'selesai_pada' => now()->setTime(16, 0),
            'kuota' => 20,
            'status' => 'DIBUKA',
        ]);

        // Mahasiswa book & cancel first queue
        $this->actingAs($mahasiswa)->post(route('mahasiswa.antrean.pesan'), [
            'schedule_id' => $schedule->id,
            'keluhan_awal' => 'Pusing ringan',
        ])->assertRedirect(route('mahasiswa.dashboard'));

        $q1 = Queue::firstOrFail();
        $this->patch(route('mahasiswa.antrean.batal', $q1))->assertRedirect();
        $this->assertEquals('DIBATALKAN', $q1->fresh()->status);

        // Mahasiswa book second queue
        $this->post(route('mahasiswa.antrean.pesan'), [
            'schedule_id' => $schedule->id,
            'keluhan_awal' => 'Demam sejak kemarin',
        ])->assertRedirect(route('mahasiswa.dashboard'));

        $queue = Queue::where('status', 'MENUNGGU')->firstOrFail();

        // Resepsionis calls queue
        $this->actingAs($resepsionis)->post(route('resepsionis.panggil', $schedule))->assertRedirect();

        // Dokter B cannot open Dokter A's queue
        $this->actingAs($dokterB)->get(route('dokter.periksa', $queue))->assertForbidden();

        // Dokter A opens and saves multi-drug examination
        $this->actingAs($dokterA)->get(route('dokter.periksa', $queue))->assertOk();
        $this->post(route('dokter.periksa.simpan', $queue), [
            'keluhan' => 'Demam tinggi',
            'diagnosis' => 'ISPA',
            'tindakan' => 'Observasi',
            'obat' => [
                ['nama_obat' => 'Paracetamol', 'dosis' => '500mg', 'aturan_pakai' => '3x1'],
                ['nama_obat' => 'Vitamin C', 'dosis' => '500mg', 'aturan_pakai' => '1x1'],
            ],
        ])->assertRedirect(route('dokter.dashboard'));

        $record = MedicalRecord::where('queue_id', $queue->id)->firstOrFail();
        $this->assertCount(2, $record->prescriptions);

        $rx1 = $record->prescriptions->first();

        // Resepsionis requests revision on rx1
        $this->actingAs($resepsionis)->post(route('resepsionis.resep.revisi', $rx1), [
            'catatan_revisi' => 'Dosis mohon diperjelas',
        ])->assertRedirect();
        $this->assertEquals('REVISI', $rx1->fresh()->status);

        // Dokter A updates diagnosis and revises rx1
        $this->actingAs($dokterA)->get(route('dokter.riwayat'))->assertOk();
        $this->put(route('dokter.rekam_medis.update', $record), [
            'keluhan' => 'Demam tinggi',
            'diagnosis' => 'Faringitis Akut',
            'tindakan' => 'Istirahat & obat',
        ])->assertRedirect();
        $this->assertEquals('Faringitis Akut', $record->fresh()->diagnosis);

        $this->put(route('dokter.resep.update', $rx1), [
            'nama_obat' => 'Paracetamol Tablet',
            'dosis' => '500mg (10 tab)',
            'aturan_pakai' => '3x1 sesudah makan',
        ])->assertRedirect();
        $this->assertEquals('DRAF', $rx1->fresh()->status);
        $this->assertNull($rx1->fresh()->catatan_revisi);

        // Resepsionis confirms rx1
        $this->actingAs($resepsionis)->post(route('resepsionis.resep.konfirmasi', $rx1))->assertRedirect();
        $this->assertEquals('DIKONFIRMASI', $rx1->fresh()->status);
        $this->assertTrue((bool) $rx1->fresh()->status_tampil);

        // Mahasiswa submits review & resepsionis moderates it
        $this->actingAs($mahasiswa)->post(route('mahasiswa.ulasan', $queue), [
            'rating' => 5,
            'komentar' => 'Dokter sangat ramah',
        ])->assertRedirect();

        $review = DoctorReview::firstOrFail();
        $this->actingAs($mahasiswa)->get(route('mahasiswa.dokter'))->assertSee('Dokter sangat ramah');

        $this->actingAs($resepsionis)->patch(route('resepsionis.ulasan.toggle', $review))->assertRedirect();
        $this->assertFalse((bool) $review->fresh()->status_tampil);
        $this->actingAs($mahasiswa)->get(route('mahasiswa.dokter'))->assertDontSee('Dokter sangat ramah');
    }
}

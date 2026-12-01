<?php

namespace Tests\Concerns;

use App\Models\DoctorProfile;
use App\Models\MedicalRecord;
use App\Models\Queue;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait CreatesElmedicData
{
    protected function makeUser(string $role, array $overrides = []): User
    {
        return User::create(array_merge([
            'nama' => ucfirst($role) . ' ' . Str::random(4),
            'email' => $role . Str::lower(Str::random(10)) . '@telkomuniversity.ac.id',
            'password' => Hash::make('password123'),
            'role' => $role,
        ], $overrides));
    }

    protected function makeMahasiswa(array $overrides = []): User
    {
        return $this->makeUser('mahasiswa', array_merge([
            'nim' => (string) random_int(100000000000, 999999999999),
            'prodi' => 'S1 Teknologi Informasi',
        ], $overrides));
    }

    protected function makeDokter(string $poli = 'UMUM'): User
    {
        $dokter = $this->makeUser('dokter');
        DoctorProfile::create(['user_id' => $dokter->id, 'jenis_poli' => $poli]);

        return $dokter;
    }

    protected function makeSchedule(User $dokter, array $overrides = []): Schedule
    {
        return Schedule::create(array_merge([
            'doctor_id' => $dokter->id,
            'mulai_pada' => now()->setTime(8, 0),
            'selesai_pada' => now()->setTime(16, 0),
            'kuota' => 20,
            'status' => 'DIBUKA',
        ], $overrides));
    }

    protected function makeQueue(User $mahasiswa, Schedule $schedule, array $overrides = []): Queue
    {
        return Queue::create(array_merge([
            'user_id' => $mahasiswa->id,
            'schedule_id' => $schedule->id,
            'nomor_urut' => $schedule->getNomorUrutBerikutnya(),
            'sumber' => 'ONLINE',
            'keluhan_awal' => 'Demam',
            'status' => 'MENUNGGU',
            'waktu_daftar' => now(),
        ], $overrides));
    }

    /** Kunjungan yang sudah selesai diperiksa, lengkap dengan rekam medisnya. */
    protected function makeFinishedVisit(User $mahasiswa, User $dokter): MedicalRecord
    {
        $queue = $this->makeQueue($mahasiswa, $this->makeSchedule($dokter), [
            'status' => 'SELESAI',
            'waktu_mulai_periksa' => now()->subMinutes(10),
            'waktu_selesai_periksa' => now(),
            'waktu_selesai' => now(),
        ]);

        return MedicalRecord::create([
            'queue_id' => $queue->id,
            'keluhan' => 'Demam',
            'diagnosis' => 'ISPA',
            'tindakan' => 'Observasi',
        ]);
    }
}

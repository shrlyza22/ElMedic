<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\DoctorProfile;
use App\Models\WeeklySchedule;
use App\Models\Schedule;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        // 1. Mahasiswa
        User::create([
            'nama' => 'Shahan Fathallah Hadyan',
            'nim' => '103032400086',
            'prodi' => 'S1 Teknologi Informasi',
            'email' => 'mahasiswa@telkomuniversity.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'mahasiswa',
            'foto' => 'images/kento.png',
        ]);

        // 2. Resepsionis
        User::create([
            'nama' => 'Nana Komatsu (Resepsionis)',
            'email' => 'resepsionis@telkomuniversity.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'resepsionis',
            'foto' => 'images/nana.jpg',
        ]);

        // 3. Dokter 1: dr. Satomi Ishihara (Poli Umum - Pagi)
        $dokter = User::create([
            'nama' => 'dr. Satomi Ishihara',
            'email' => 'dokter@telkomuniversity.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'dokter'
        ]);

        DoctorProfile::create([
            'user_id' => $dokter->id,
            'jenis_poli' => 'UMUM',
            'foto' => 'images/satomi.jpg',
        ]);

        $weekly = WeeklySchedule::create([
            'doctor_id' => $dokter->id,
            'hari' => 'Jumat',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '16:00:00',
            'lintas_hari' => false,
            'kuota' => 25
        ]);

        Schedule::create([
            'doctor_id' => $dokter->id,
            'weekly_schedule_id' => $weekly->id,
            'mulai_pada' => now()->format('Y-m-d') . ' 08:00:00',
            'selesai_pada' => now()->format('Y-m-d') . ' 16:00:00',
            'kuota' => 25,
            'status' => 'DIBUKA'
        ]);

        // 4. Dokter 2: drg. Minami Hamabe (Poli Gigi)
        $dokterGigi = User::create([
            'nama' => 'drg. Minami Hamabe',
            'email' => 'doktergigi@telkomuniversity.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'dokter'
        ]);

        DoctorProfile::create([
            'user_id' => $dokterGigi->id,
            'jenis_poli' => 'GIGI',
            'foto' => 'images/minami.jpg',
        ]);

        $weeklyGigi = WeeklySchedule::create([
            'doctor_id' => $dokterGigi->id,
            'hari' => 'Jumat',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '15:00:00',
            'lintas_hari' => false,
            'kuota' => 15
        ]);

        Schedule::create([
            'doctor_id' => $dokterGigi->id,
            'weekly_schedule_id' => $weeklyGigi->id,
            'mulai_pada' => now()->format('Y-m-d') . ' 09:00:00',
            'selesai_pada' => now()->format('Y-m-d') . ' 15:00:00',
            'kuota' => 15,
            'status' => 'DIBUKA'
        ]);

        // 5. Dokter 3: dr. Mei Nagano (Poli Umum - Sore)
        $dokterUmum2 = User::create([
            'nama' => 'dr. Mei Nagano',
            'email' => 'dokter.sore@telkomuniversity.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'dokter'
        ]);

        DoctorProfile::create([
            'user_id' => $dokterUmum2->id,
            'jenis_poli' => 'UMUM',
            'foto' => 'images/mei.jpg',
        ]);

        $weeklyUmum2 = WeeklySchedule::create([
            'doctor_id' => $dokterUmum2->id,
            'hari' => 'Jumat',
            'jam_mulai' => '13:30:00',
            'jam_selesai' => '18:00:00',
            'lintas_hari' => false,
            'kuota' => 20
        ]);

        Schedule::create([
            'doctor_id' => $dokterUmum2->id,
            'weekly_schedule_id' => $weeklyUmum2->id,
            'mulai_pada' => now()->format('Y-m-d') . ' 13:30:00',
            'selesai_pada' => now()->format('Y-m-d') . ' 18:00:00',
            'kuota' => 20,
            'status' => 'DIBUKA'
        ]);
    }
}
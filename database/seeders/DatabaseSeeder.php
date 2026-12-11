<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\DoctorProfile;
use App\Models\WeeklySchedule;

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

        foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $hari) {
            WeeklySchedule::create([
                'doctor_id' => $dokter->id,
                'hari' => $hari,
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '16:00:00',
                'lintas_hari' => false,
                'kuota' => 25,
            ]);
        }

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

        foreach (['Senin', 'Rabu', 'Jumat'] as $hari) {
            WeeklySchedule::create([
                'doctor_id' => $dokterGigi->id,
                'hari' => $hari,
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '15:00:00',
                'lintas_hari' => false,
                'kuota' => 15,
            ]);
        }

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

        foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $hari) {
            WeeklySchedule::create([
                'doctor_id' => $dokterUmum2->id,
                'hari' => $hari,
                'jam_mulai' => '13:30:00',
                'jam_selesai' => '18:00:00',
                'lintas_hari' => false,
                'kuota' => 20,
            ]);
        }

        // 6. Sesi praktik 7 hari ke depan dibuat otomatis dari pola mingguan
        WeeklySchedule::buatSesi(today(), 7);
    }
}
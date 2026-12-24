<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable {
    use Notifiable;

   protected $fillable = ['nama', 'nim', 'prodi', 'email', 'password', 'google_id', 'role', 'foto'];
    protected $hidden = ['password', 'remember_token'];

    public function doctorProfile() {
        return $this->hasOne(DoctorProfile::class);
    }
    /** Foto akun; untuk dokter memakai foto profil dokter bila foto akun kosong. */
    public function getFotoTampilAttribute(): ?string {
        return $this->foto ?: ($this->role === 'dokter' ? $this->doctorProfile?->foto : null);
    }
    /** Nama untuk ulasan publik: "Alya Putri Ramadhani" menjadi "Alya R." */
    public function getNamaSamaranAttribute(): string {
        $kata = preg_split('/\s+/', trim($this->nama));
        return count($kata) > 1 ? $kata[0] . ' ' . mb_strtoupper(mb_substr(end($kata), 0, 1)) . '.' : $kata[0];
    }
    public function weeklySchedules() {
        return $this->hasMany(WeeklySchedule::class, 'doctor_id');
    }
    public function schedules() {
        return $this->hasMany(Schedule::class, 'doctor_id');
    }
    public function queues() {
        return $this->hasMany(Queue::class, 'user_id');
    }
    public function doctorQueues() {
        return $this->hasManyThrough(Queue::class, Schedule::class, 'doctor_id', 'schedule_id');
    }
}

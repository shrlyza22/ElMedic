<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model {
    protected $fillable = ['doctor_id', 'weekly_schedule_id', 'mulai_pada', 'selesai_pada', 'kuota', 'status'];

    protected $casts = [
        'mulai_pada' => 'datetime',
        'selesai_pada' => 'datetime',
    ];

    public function doctor() {
        return $this->belongsTo(User::class, 'doctor_id');
    }
    public function weeklySchedule() {
        return $this->belongsTo(WeeklySchedule::class);
    }
    public function queues() {
        return $this->hasMany(Queue::class);
    }
    public function sudahBerakhir(): bool {
        return $this->selesai_pada !== null && $this->selesai_pada->isPast();
    }
    /** Sesi yang masih bisa dipesan: belum berakhir. */
    public function scopeBelumBerakhir($query) {
        return $query->where('selesai_pada', '>', now());
    }
    public function cekKetersediaan(): bool {
        if ($this->status !== 'DIBUKA') return false;
        $terdaftar = $this->queues()->whereNotIn('status', ['DIBATALKAN'])->count();
        return $terdaftar < $this->kuota;
    }
    public function getNomorUrutBerikutnya(): int {
        $max = $this->queues()->max('nomor_urut') ?? 0;
        return $max + 1;
    }
}

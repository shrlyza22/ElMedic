<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeeklySchedule extends Model {
    protected $fillable = ['doctor_id', 'hari', 'jam_mulai', 'jam_selesai', 'lintas_hari', 'kuota'];

    public function doctor() {
        return $this->belongsTo(User::class, 'doctor_id');
    }
    public function schedules() {
        return $this->hasMany(Schedule::class);
    }
}

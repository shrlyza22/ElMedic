<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalRecord extends Model {
    protected $fillable = ['queue_id', 'keluhan', 'diagnosis', 'tindakan'];

    public function queue() {
        return $this->belongsTo(Queue::class);
    }
    public function prescriptions() {
        return $this->hasMany(Prescription::class);
    }
    public function sickNote() {
        return $this->hasOne(SickNote::class);
    }
}

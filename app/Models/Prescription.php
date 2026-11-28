<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prescription extends Model {
    protected $fillable = ['medical_record_id', 'nama_obat', 'dosis', 'aturan_pakai', 'status', 'catatan_revisi', 'status_tampil'];

    public function medicalRecord() {
        return $this->belongsTo(MedicalRecord::class);
    }
}

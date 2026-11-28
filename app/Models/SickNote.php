<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SickNote extends Model {
    protected $fillable = ['medical_record_id', 'jumlah_hari', 'tanggal_mulai', 'tanggal_selesai', 'tanggal_terbit', 'nomor_surat', 'status'];

    public function medicalRecord() {
        return $this->belongsTo(MedicalRecord::class);
    }

    public static function generateNomorSurat(): string {
        $year = now()->format('Y');
        $month = now()->format('m');
        $count = self::whereYear('created_at', $year)->whereMonth('created_at', $month)->count() + 1;
        return sprintf('SKS/%s/%s/%04d', $year, $month, $count);
    }
}

<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SickNote extends Model {
    protected $fillable = ['medical_record_id', 'jumlah_hari', 'tanggal_mulai', 'tanggal_selesai', 'tanggal_terbit', 'nomor_surat', 'status'];

    public function medicalRecord() {
        return $this->belongsTo(MedicalRecord::class);
    }

    /**
     * Nomor surat berurutan per bulan terbit: SKS/YYYY/MM/0001.
     * Diambil dari nomor terakhir yang sudah diterbitkan, bukan dari jumlah SKS yang dibuat,
     * sehingga urutan penerbitan yang berbeda dari urutan pembuatan tidak menghasilkan nomor ganda.
     */
    public static function generateNomorSurat(): string {
        $prefix = sprintf('SKS/%s/%s/', now()->format('Y'), now()->format('m'));
        $terakhir = self::where('nomor_surat', 'like', $prefix . '%')
            ->orderByDesc('nomor_surat')
            ->value('nomor_surat');
        $urut = $terakhir ? ((int) substr($terakhir, strlen($prefix))) + 1 : 1;

        return $prefix . sprintf('%04d', $urut);
    }
}

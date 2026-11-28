<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model {
    protected $fillable = ['tanggal', 'jenis_poli', 'keterangan'];

    public static function cekHariLibur($tanggal, $jenisPoli): bool {
        return self::whereDate('tanggal', $tanggal)
            ->where('jenis_poli', $jenisPoli)
            ->exists();
    }
}

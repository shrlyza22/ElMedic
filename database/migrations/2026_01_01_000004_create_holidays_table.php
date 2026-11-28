<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->enum('jenis_poli', ['UMUM', 'GIGI']);
            $table->string('keterangan');
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('holidays');
    }
};

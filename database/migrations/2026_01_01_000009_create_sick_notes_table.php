<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('sick_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')->unique()->constrained('medical_records')->cascadeOnDelete();
            $table->integer('jumlah_hari');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->date('tanggal_terbit')->nullable();
            $table->string('nomor_surat')->nullable()->unique();
            $table->enum('status', ['DIAJUKAN', 'DISETUJUI', 'DITERBITKAN'])->default('DIAJUKAN');
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('sick_notes');
    }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')->constrained('medical_records')->cascadeOnDelete();
            $table->string('nama_obat');
            $table->string('dosis');
            $table->string('aturan_pakai');
            $table->enum('status', ['DRAF', 'DIKONFIRMASI', 'REVISI'])->default('DRAF');
            $table->text('catatan_revisi')->nullable();
            $table->boolean('status_tampil')->default(false);
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('prescriptions');
    }
};

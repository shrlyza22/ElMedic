<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('queues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->integer('nomor_urut');
            $table->enum('sumber', ['ONLINE', 'WALK_IN'])->default('ONLINE');
            $table->text('keluhan_awal');
            $table->enum('status', ['MENUNGGU', 'DIPANGGIL', 'DIPERIKSA', 'SELESAI', 'TIDAK_HADIR', 'DIBATALKAN'])->default('MENUNGGU');
            $table->dateTime('waktu_daftar')->useCurrent();
            $table->dateTime('waktu_dipanggil')->nullable();
            $table->dateTime('waktu_mulai_periksa')->nullable();
            $table->dateTime('waktu_selesai_periksa')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('queues');
    }
};

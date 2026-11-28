<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('weekly_schedule_id')->nullable()->constrained('weekly_schedules')->nullOnDelete();
            $table->dateTime('mulai_pada');
            $table->dateTime('selesai_pada');
            $table->integer('kuota');
            $table->enum('status', ['TERJADWAL', 'DIBUKA', 'DITUTUP', 'DIBATALKAN'])->default('DIBUKA');
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('schedules');
    }
};

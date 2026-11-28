<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('doctor_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_id')->unique()->constrained('queues')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1 - 5
            $table->text('komentar')->nullable();
            $table->boolean('status_tampil')->default(true);
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('doctor_reviews');
    }
};

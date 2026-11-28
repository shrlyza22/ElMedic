<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_id')->unique()->constrained('queues')->cascadeOnDelete();
            $table->text('keluhan');
            $table->text('diagnosis');
            $table->text('tindakan');
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('medical_records');
    }
};

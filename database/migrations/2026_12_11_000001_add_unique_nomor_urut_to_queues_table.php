<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Menjamin di level database bahwa nomor urut dalam satu sesi tidak pernah ganda. */
    public function up(): void {
        Schema::table('queues', function (Blueprint $table) {
            $table->unique(['schedule_id', 'nomor_urut'], 'queues_schedule_nomor_unique');
        });
    }
    public function down(): void {
        Schema::table('queues', function (Blueprint $table) {
            $table->dropUnique('queues_schedule_nomor_unique');
        });
    }
};

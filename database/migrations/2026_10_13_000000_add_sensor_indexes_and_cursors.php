<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensor_simulation_cursors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('well_id')->constrained('wells')->cascadeOnDelete();
            $table->string('activity_type', 50);
            $table->unsignedInteger('next_sequence')->default(1);
            $table->timestamps();
            $table->unique(['well_id', 'activity_type'], 'sensor_cursor_well_activity_unique');
        });

        Schema::table('raw_well_datasets', function (Blueprint $table) {
            $table->unique(['well_id', 'activity_type', 'sequence_number'], 'raw_well_sequence_unique');
        });

        Schema::table('realtime_sensor_logs', function (Blueprint $table) {
            $table->index(['well_id', 'id'], 'sensor_well_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('realtime_sensor_logs', fn (Blueprint $table) => $table->dropIndex('sensor_well_id_idx'));
        Schema::table('raw_well_datasets', fn (Blueprint $table) => $table->dropUnique('raw_well_sequence_unique'));
        Schema::dropIfExists('sensor_simulation_cursors');
    }
};

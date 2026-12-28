<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realtime_sensor_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('well_id')->constrained('wells')->onDelete('cascade');
            $table->string('activity_type', 50)->default('drilling');

            // Combined Parameters
            $table->double('blockpos')->default(0.0);
            $table->double('bitdepth')->default(0.0);
            $table->double('md')->default(0.0);
            $table->double('hookload')->default(0.0);
            $table->double('mudflowin')->default(0.0);
            $table->double('rop')->default(0.0);
            $table->double('rpm')->default(0.0);
            $table->double('torqa')->default(0.0);
            $table->double('stppress')->default(0.0);
            $table->double('woba')->default(0.0);
            $table->double('speeddown')->default(0.0);
            $table->double('speedup')->default(0.0);

            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamps();

            $table->index(['well_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realtime_sensor_logs');
    }
};
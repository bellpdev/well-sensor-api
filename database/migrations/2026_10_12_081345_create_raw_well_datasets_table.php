<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_well_datasets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('well_id')->constrained('wells')->onDelete('cascade');
            $table->string('activity_type', 50)->default('drilling'); // 'drilling' atau 'casing_trip'
            $table->integer('sequence_number');

            // Combined Parameters (Drilling & Casing Trip)
            $table->double('blockpos')->default(0.0);
            $table->double('bitdepth')->default(0.0);
            $table->double('md')->default(0.0);
            $table->double('hookload')->default(0.0); // Mewakili Hookload & hklda
            $table->double('mudflowin')->default(0.0);
            $table->double('rop')->default(0.0);      // Parameter Drilling (Default 0.0 saat Casing)
            $table->double('rpm')->default(0.0);      // Parameter Drilling (Default 0.0 saat Casing)
            $table->double('torqa')->default(0.0);    // Parameter Drilling (Default 0.0 saat Casing)
            $table->double('stppress')->default(0.0);
            $table->double('woba')->default(0.0);     // Parameter Drilling (Default 0.0 saat Casing)
            $table->double('speeddown')->default(0.0);// Parameter Casing (Default 0.0 saat Drilling)
            $table->double('speedup')->default(0.0);  // Parameter Casing (Default 0.0 saat Drilling)

            $table->timestamps();

            $table->index(['well_id', 'activity_type', 'sequence_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_well_datasets');
    }
};
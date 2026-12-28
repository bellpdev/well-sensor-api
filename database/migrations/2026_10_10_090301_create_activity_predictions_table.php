<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('well_id')->constrained('wells')->onDelete('cascade');

            $table->double('bitdepth');
            $table->double('md');
            $table->double('hookload');
            $table->double('mudflowin');
            $table->double('rpm');
            $table->double('torqa');
            $table->double('woba');
            $table->double('blockpos');
            $table->double('rop');
            $table->double('stppress');

            $table->integer('prediction_code');
            $table->string('prediction_label', 100);
            $table->double('confidence');
            $table->string('confidence_level', 20);

            $table->json('probabilities')->nullable();
            $table->json('rule_signals')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_predictions');
    }
};
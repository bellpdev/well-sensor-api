<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menjaga foreign key pada migrasi wells di fresh install; aman untuk DB lama.
        if (! Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('code', 50)->unique();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Tabel juga dimiliki oleh migrasi lama; jangan hapus dari migrasi kompatibilitas.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('kel_kec');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('kel_kec', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelurahan')->nullable();
            $table->string('nama_kecamatan')->nullable();
            $table->timestamps();
        });
    }
};

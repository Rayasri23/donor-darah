<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stok_darah', function (Blueprint $table) {
            $table->id();
            $table->string('golongan_darah'); // A, B, AB, O
            $table->string('rhesus'); // Positif / Negatif
            $table->integer('jumlah')->default(0); // Jumlah kantong darah
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_darah');
    }
};

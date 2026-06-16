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
        Schema::table('data_pengguna', function (Blueprint $table) {
            Schema::table('data_pengguna', function (Blueprint $table) {
            // Hapus kolom kel_kec lama
            $table->dropColumn('kel_kec');

            // Tambahkan dua kolom baru
            $table->string('kelurahan')->nullable()->after('alamat');
            $table->string('kecamatan')->nullable()->after('kelurahan');
        });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_pengguna', function (Blueprint $table) {
            Schema::table('data_pengguna', function (Blueprint $table) {
            // Kembalikan ke struktur semula jika rollback
            $table->dropColumn(['kelurahan', 'kecamatan']);
            $table->string('kel_kec')->nullable()->after('alamat');
        });
        });
    }
};

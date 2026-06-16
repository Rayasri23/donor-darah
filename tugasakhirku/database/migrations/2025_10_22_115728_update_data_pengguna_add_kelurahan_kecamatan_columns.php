<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            if (!Schema::hasColumn('users', 'kelurahan')) {
                $table->string('kelurahan')->nullable();
            }

            if (!Schema::hasColumn('users', 'kecamatan')) {
                $table->string('kecamatan')->nullable();
            }

            if (Schema::hasColumn('users', 'kel_kec')) {
                $table->dropColumn('kel_kec');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            if (!Schema::hasColumn('users', 'kel_kec')) {
                $table->string('kel_kec')->nullable();
            }

            if (Schema::hasColumn('users', 'kelurahan')) {
                $table->dropColumn('kelurahan');
            }

            if (Schema::hasColumn('users', 'kecamatan')) {
                $table->dropColumn('kecamatan');
            }
        });
    }
};

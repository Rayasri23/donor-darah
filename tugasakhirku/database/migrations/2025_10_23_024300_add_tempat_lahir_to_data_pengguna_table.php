<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_pengguna', function (Blueprint $table) {
            if (!Schema::hasColumn('data_pengguna', 'tempat_lahir')) {
                $table->string('tempat_lahir')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('data_pengguna', function (Blueprint $table) {
            if (Schema::hasColumn('data_pengguna', 'tempat_lahir')) {
                $table->dropColumn('tempat_lahir');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Mengubah kolom location_id menjadi location (string)
     * karena Android app mengirim location sebagai string, bukan ID
     */
    public function up(): void
    {
        // Cek apakah kolom location_id ada
        if (Schema::hasColumn('donation_requests', 'location_id')) {
            // Coba drop foreign key dengan try-catch karena nama constraint bisa berbeda
            try {
                Schema::table('donation_requests', function (Blueprint $table) {
                    $table->dropForeign(['location_id']);
                });
            } catch (\Exception $e) {
                // Foreign key mungkin tidak ada atau sudah dihapus, lanjut saja
            }
            
            Schema::table('donation_requests', function (Blueprint $table) {
                $table->dropColumn('location_id');
            });
        }

        // Tambah kolom location sebagai string jika belum ada
        if (!Schema::hasColumn('donation_requests', 'location')) {
            Schema::table('donation_requests', function (Blueprint $table) {
                $table->string('location', 255)->nullable()->after('donor_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('donation_requests', 'location')) {
            Schema::table('donation_requests', function (Blueprint $table) {
                $table->dropColumn('location');
            });
        }

        if (!Schema::hasColumn('donation_requests', 'location_id')) {
            Schema::table('donation_requests', function (Blueprint $table) {
                $table->foreignId('location_id')
                    ->nullable()
                    ->constrained('user_locations')
                    ->cascadeOnDelete();
            });
        }
    }
};

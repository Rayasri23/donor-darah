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
        Schema::table('user_locations', function (Blueprint $table) {
            if (!Schema::hasColumn('user_locations', 'label')) {
                $table->string('label')->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('user_locations', 'is_primary')) {
                $table->boolean('is_primary')->default(false)->after('longitude');
            }
            if (!Schema::hasColumn('user_locations', 'is_donor')) {
                // Default to true so existing locations are visible as donors by default
                $table->boolean('is_donor')->default(true)->after('is_primary');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_locations', function (Blueprint $table) {
            $table->dropColumn(['label', 'is_primary', 'is_donor']);
        });
    }
};

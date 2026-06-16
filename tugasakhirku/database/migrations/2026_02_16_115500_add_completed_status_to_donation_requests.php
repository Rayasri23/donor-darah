<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add completed_at column if not exists
        if (!Schema::hasColumn('donation_requests', 'completed_at')) {
            Schema::table('donation_requests', function (Blueprint $table) {
                $table->timestamp('completed_at')->nullable()->after('updated_at');
            });
        }

        // 2. Modify status enum to include new statuses
        // We use raw statement for MySQL ensuring all statuses are included
        DB::statement("ALTER TABLE donation_requests MODIFY COLUMN status ENUM('pending', 'accepted', 'rejected', 'cancelled', 'on_the_way', 'arrived', 'completed') NOT NULL DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('donation_requests', 'completed_at')) {
            Schema::table('donation_requests', function (Blueprint $table) {
                $table->dropColumn('completed_at');
            });
        }
    }
};

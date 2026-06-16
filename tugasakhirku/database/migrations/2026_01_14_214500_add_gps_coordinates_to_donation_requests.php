<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donation_requests', function (Blueprint $table) {
            $table->double('requester_lat')->nullable()->after('message');
            $table->double('requester_lng')->nullable()->after('requester_lat');
            $table->double('donor_lat')->nullable()->after('requester_lng');
            $table->double('donor_lng')->nullable()->after('donor_lat');
        });
    }

    public function down(): void
    {
        Schema::table('donation_requests', function (Blueprint $table) {
            $table->dropColumn(['requester_lat', 'requester_lng', 'donor_lat', 'donor_lng']);
        });
    }
};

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
        Schema::table('road_edges', function (Blueprint $table) {
            $table->string('road_name')->nullable()->after('label')->comment('Nama jalan atau nama tempat');
            $table->string('highway_type')->default('unknown')->after('road_name')->comment('Tipe OSM highway untuk routing (primary, residential, dll)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('road_edges', function (Blueprint $table) {
            $table->dropColumn(['road_name', 'highway_type']);
        });
    }
};

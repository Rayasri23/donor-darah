<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osm_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 100);      // hospital, school, road, government, dll
            $table->string('amenity', 100)->nullable(); // OSM amenity tag
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('address', 500)->nullable();
            $table->timestamps();

            $table->index('name');
            $table->index('category');
            $table->index(['latitude', 'longitude']);
        });

        // FULLTEXT index terpisah untuk MySQL
        DB::statement('ALTER TABLE osm_locations ADD FULLTEXT INDEX ft_name (name)');
    }

    public function down(): void
    {
        Schema::dropIfExists('osm_locations');
    }
};

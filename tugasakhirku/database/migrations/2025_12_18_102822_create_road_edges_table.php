<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
            Schema::create('road_edges', function (Blueprint $table) {
            $table->id();

            $table->string('from_node_code');
            $table->string('to_node_code');
        

            $table->double('length_m');
            $table->boolean('one_way')->default(false);
            $table->double('weight');
            $table->string('label')->nullable();

            $table->timestamps();

            $table->index('from_node_code');
            $table->index('to_node_code');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('road_edges');
    }
};

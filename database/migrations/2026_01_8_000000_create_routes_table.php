<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->string('route_id')->unique();
            $table->string('route_short_name');
            $table->string('route_long_name');
            $table->integer('route_type');
            $table->string('route_color', 6)->default('0178BC');
            $table->string('route_text_color', 6)->default('FFFFFF');
            $table->timestamps();
        });

        // Table pivot pour la relation many-to-many
        Schema::create('route_stop', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained()->onDelete('cascade');
            $table->foreignId('bus_stop_id')->constrained()->onDelete('cascade');
            $table->integer('stop_sequence')->default(0);
            $table->timestamps();
            
            $table->unique(['route_id', 'bus_stop_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_stop');
        Schema::dropIfExists('routes');
    }
};
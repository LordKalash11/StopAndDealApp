<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_stops', function (Blueprint $table) {
            $table->id();
            $table->string('stop_id')->unique();
            $table->string('stop_name');
            $table->decimal('stop_lat', 10, 8);
            $table->decimal('stop_lon', 11, 8);
            $table->string('stop_code')->nullable();
            $table->text('stop_desc')->nullable();
            $table->string('zone_id')->nullable();
            $table->integer('wheelchair_boarding')->default(0);
            $table->timestamps();
            
            $table->index(['stop_lat', 'stop_lon']);
            $table->index('stop_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_stops');
    }
};
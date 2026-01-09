
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('trip_id', 50)->unique()->comment('Identifiant GTFS');
            $table->foreignId('route_id')->constrained('routes')->onDelete('cascade');
            $table->string('service_id', 50)->comment('Calendrier de service');
            $table->string('trip_headsign')->nullable()->comment('Destination affichée');
            $table->string('trip_short_name', 50)->nullable();
            $table->enum('direction_id', ['0', '1'])->nullable()->comment('0=aller, 1=retour');
            $table->string('block_id', 50)->nullable();
            $table->string('shape_id', 50)->nullable()->comment('Tracé géographique');
            $table->enum('wheelchair_accessible', ['0', '1', '2'])->default('0');
            $table->enum('bikes_allowed', ['0', '1', '2'])->default('0');
            $table->timestamps();
            
            // Index
            $table->index('service_id');
            $table->index('direction_id');
            $table->index(['route_id', 'direction_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
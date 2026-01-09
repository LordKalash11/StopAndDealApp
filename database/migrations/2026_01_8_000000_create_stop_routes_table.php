
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stop_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_stop_id')->constrained('bus_stops')->onDelete('cascade');
            $table->foreignId('route_id')->constrained('routes')->onDelete('cascade');
            $table->integer('trips_count')->default(0)->comment('Nombre de passages par jour');
            $table->timestamps();
            
            // Index
            $table->unique(['bus_stop_id', 'route_id']);
            $table->index('route_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stop_routes');
    }
};
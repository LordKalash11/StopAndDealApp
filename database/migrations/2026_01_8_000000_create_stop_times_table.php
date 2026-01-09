
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stop_times', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->onDelete('cascade');
            $table->foreignId('bus_stop_id')->constrained('bus_stops')->onDelete('cascade');
            $table->time('arrival_time')->comment('Heure d\'arrivée (peut dépasser 24h)');
            $table->time('departure_time')->comment('Heure de départ');
            $table->integer('stop_sequence')->comment('Ordre de l\'arrêt dans le parcours');
            $table->string('stop_headsign')->nullable()->comment('Destination depuis cet arrêt');
            $table->enum('pickup_type', ['0', '1', '2', '3'])->default('0')
                ->comment('0=régulier, 1=non disponible, 2=sur demande téléphone, 3=sur demande conducteur');
            $table->enum('drop_off_type', ['0', '1', '2', '3'])->default('0');
            $table->decimal('shape_dist_traveled', 10, 2)->nullable()->comment('Distance parcourue');
            $table->boolean('timepoint')->default(true)->comment('Horaire exact ou approximatif');
            $table->timestamps();
            
            // Index composites pour optimiser les requêtes horaires
            $table->index(['trip_id', 'stop_sequence']);
            $table->index(['bus_stop_id', 'arrival_time']);
            $table->index(['trip_id', 'bus_stop_id']);
            
            // Contrainte d'unicité
            $table->unique(['trip_id', 'stop_sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stop_times');
    }
};
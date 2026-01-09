
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->onDelete('cascade');
            $table->foreignId('reviewer_id')->constrained('users')->onDelete('cascade')
                ->comment('Utilisateur qui laisse l\'avis');
            $table->foreignId('reviewed_id')->constrained('users')->onDelete('cascade')
                ->comment('Utilisateur évalué');
            $table->tinyInteger('rating')->comment('Note de 1 à 5');
            $table->text('comment')->nullable();
            $table->enum('role', ['buyer', 'seller'])->comment('Rôle de l\'évaluateur');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            
            // Contrainte : un seul avis par transaction
            $table->unique(['listing_id', 'reviewer_id']);
            
            // Index
            $table->index('reviewed_id');
            $table->index(['reviewed_id', 'rating']);
            $table->index('published_at');
            
            // Contrainte de validation de la note
            $table->check('rating BETWEEN 1 AND 5');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
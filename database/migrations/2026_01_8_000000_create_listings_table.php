
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('bus_stop_id')->constrained('bus_stops')->onDelete('restrict');
            $table->foreignId('category_id')->constrained('categories')->onDelete('restrict');
            $table->string('title');
            $table->text('description');
            $table->decimal('price', 10, 2)->comment('Prix en euros');
            $table->char('locker_code', 4)->comment('Code casier à 4 chiffres');
            $table->string('locker_number', 10)->nullable()->comment('Numéro de casier');
            $table->enum('condition', ['new', 'like_new', 'good', 'fair', 'poor'])
                ->default('good')->comment('État de l\'objet');
            $table->enum('status', ['draft', 'available', 'reserved', 'sold', 'cancelled'])
                ->default('available');
            $table->foreignId('reserved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('reserved_at')->nullable();
            $table->timestamp('sold_at')->nullable();
            $table->integer('views_count')->default(0);
            $table->integer('favorites_count')->default(0);
            $table->integer('messages_count')->default(0);
            $table->boolean('is_featured')->default(false)->comment('Mise en avant');
            $table->boolean('is_urgent')->default(false)->comment('Vente urgente');
            $table->timestamp('expires_at')->nullable()->comment('Date d\'expiration de l\'annonce');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Index pour les recherches et filtres
            $table->index('status');
            $table->index('category_id');
            $table->index('bus_stop_id');
            $table->index('user_id');
            $table->index('price');
            $table->index('created_at');
            $table->index('published_at');
            $table->index('is_featured');
            $table->index('is_urgent');
            $table->index(['status', 'published_at']);
            $table->index(['category_id', 'status']);
            $table->index(['bus_stop_id', 'status']);
            
            // Index full-text pour la recherche
            $table->fullText(['title', 'description'], 'listings_fulltext_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
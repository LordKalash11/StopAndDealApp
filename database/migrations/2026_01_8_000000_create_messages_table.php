
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->onDelete('cascade');
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('recipient_id')->constrained('users')->onDelete('cascade');
            $table->text('content');
            $table->enum('type', ['text', 'system', 'offer'])->default('text');
            $table->decimal('offer_amount', 10, 2)->nullable()->comment('Montant si type=offer');
            $table->timestamp('read_at')->nullable();
            $table->boolean('is_archived_by_sender')->default(false);
            $table->boolean('is_archived_by_recipient')->default(false);
            $table->timestamps();
            $table->softDeletes();
            
            // Index pour les boîtes de réception
            $table->index(['recipient_id', 'read_at']);
            $table->index(['sender_id', 'created_at']);
            $table->index(['listing_id', 'created_at']);
            $table->index(['sender_id', 'recipient_id', 'listing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('name');
            $table->json('filters')->comment('Critères de recherche');
            $table->boolean('email_alerts')->default(false);
            $table->enum('alert_frequency', ['instant', 'daily', 'weekly'])->default('daily');
            $table->timestamp('last_checked_at')->nullable();
            $table->integer('new_results_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // Index
            $table->index(['user_id', 'is_active']);
            $table->index('last_checked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_searches');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('badge_award_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('family_id')->nullable()->constrained('badge_families')->nullOnDelete();
            $table->foreignId('badge_id')->nullable()->constrained('badges')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 30);
            $table->string('source', 40);
            $table->timestamp('occurred_at');
            $table->timestamp('ended_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'family_id', 'occurred_at']);
            $table->index(['badge_id', 'user_id', 'ended_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('badge_award_histories');
    }
};

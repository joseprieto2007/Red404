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
        foreach (['post_likes' => 'post_id', 'answer_likes' => 'answer_id', 'bookmarks' => 'post_id'] as $name => $target) {
            Schema::create($name, function (Blueprint $table) use ($target): void {
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId($target)->constrained()->cascadeOnDelete();
                $table->primary(['user_id', $target]);
            });
        }

        Schema::create('media_uploads', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path')->unique();
            $table->foreignId('post_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('answer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('target_type', 20);
            $table->unsignedBigInteger('target_id');
            $table->string('reason', 30);
            $table->text('detail')->nullable();
            $table->text('resolution')->nullable();
            $table->string('status', 20)->default('pending');
            $table->boolean('pending_slot')->nullable()->default(true);
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['reporter_id', 'target_type', 'target_id', 'pending_slot'], 'reports_pending_unique');
            $table->index(['status', 'created_at']);
        });

        Schema::create('moderation_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('target_type', 20);
            $table->unsignedBigInteger('target_id');
            $table->string('action', 30);
            $table->text('reason');
            $table->timestamp('created_at');
            $table->index(['target_type', 'target_id', 'created_at']);
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['notifications', 'moderation_actions', 'reports', 'media_uploads', 'bookmarks', 'answer_likes', 'post_likes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

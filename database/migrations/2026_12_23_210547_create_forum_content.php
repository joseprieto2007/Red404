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
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->string('title', 150);
            $table->json('document');
            $table->longText('body_text');
            $table->timestamp('edited_at')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['hidden_at', 'deleted_at', 'created_at']);
            $table->index(['author_id', 'created_at']);
        });

        Schema::create('post_tag', function (Blueprint $table): void {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['post_id', 'tag_id']);
        });

        Schema::create('answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('document');
            $table->longText('body_text');
            $table->timestamp('edited_at')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->unique(['post_id', 'id']);
            $table->index(['author_id', 'created_at']);
        });

        Schema::create('accepted_solutions', function (Blueprint $table): void {
            $table->foreignId('post_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('answer_id');
            $table->foreign(['post_id', 'answer_id'])->references(['post_id', 'id'])->on('answers')->cascadeOnDelete();
        });

        Schema::create('comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('answer_id')->nullable();
            $table->foreign(['post_id', 'answer_id'])->references(['post_id', 'id'])->on('answers')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('body', 1000);
            $table->timestamp('edited_at')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['post_id', 'answer_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['comments', 'accepted_solutions', 'answers', 'post_tag', 'posts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

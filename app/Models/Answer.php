<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\AnswerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $author_id
 * @property int $post_id
 * @property array<string, mixed> $document
 * @property string $body_text
 * @property CarbonInterface|null $edited_at
 * @property CarbonInterface|null $hidden_at
 */
#[Fillable(['document', 'body_text'])]
class Answer extends Model
{
    /** @use HasFactory<AnswerFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['document' => 'array', 'edited_at' => 'datetime', 'hidden_at' => 'datetime'];
    }

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<Comment, $this> */
    public function visibleComments(): HasMany
    {
        return $this->comments()->visible();
    }

    /** @return BelongsToMany<User, $this> */
    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'answer_likes');
    }

    /** @param Builder<Answer> $query */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->whereNull('answers.hidden_at')->whereHas('post', fn (Builder $post) => $post->visible());
    }
}

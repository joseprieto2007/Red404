<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $author_id
 * @property int $post_id
 * @property int|null $answer_id
 * @property string $body
 * @property CarbonInterface|null $hidden_at
 * @property CarbonInterface|null $edited_at
 */
#[Fillable(['body'])]
class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['edited_at' => 'datetime', 'hidden_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** @return BelongsTo<Answer, $this> */
    public function answer(): BelongsTo
    {
        return $this->belongsTo(Answer::class);
    }

    /** @param Builder<Comment> $query */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->whereNull('comments.hidden_at')->whereHas('post', fn (Builder $post) => $post->visible())
            ->where(fn (Builder $parent) => $parent->whereNull('answer_id')->orWhereHas('answer', fn (Builder $answer) => $answer->visible()));
    }
}

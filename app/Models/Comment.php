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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $author_id
 * @property int $post_id
 * @property int|null $answer_id
 * @property int|null $parent_id
 * @property int|null $reply_to_id
 * @property bool $is_answer
 * @property string $body
 * @property CarbonInterface|null $hidden_at
 * @property CarbonInterface|null $edited_at
 */
#[Fillable(['body', 'parent_id', 'reply_to_id', 'is_answer'])]
class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['is_answer' => 'boolean', 'edited_at' => 'datetime', 'hidden_at' => 'datetime'];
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

    /** @return BelongsTo<Comment, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return BelongsTo<Comment, $this> */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    /** @return HasMany<Comment, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @param Builder<Comment> $query */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->whereNull('comments.hidden_at')
            ->whereHas('post', fn (Builder $post) => $post->visible())
            ->where(fn (Builder $parent) => $parent->whereNull('comments.parent_id')
                ->orWhereHas('parent', fn (Builder $parent) => $parent->whereNull('hidden_at')))
            ->where(fn (Builder $parent) => $parent->whereNull('comments.answer_id')
                ->orWhereHas('answer', fn (Builder $answer) => $answer->visible()));
    }
}

<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int|null $author_id
 * @property int $category_id
 * @property string $type
 * @property string $title
 * @property array<string, mixed> $document
 * @property string $body_text
 * @property CarbonInterface|null $published_at
 * @property CarbonInterface|null $pinned_until
 * @property int|null $pin_duration_hours
 * @property CarbonInterface|null $edited_at
 * @property CarbonInterface|null $hidden_at
 * @property CarbonInterface|null $closed_at
 * @property CarbonInterface|null $deleted_at
 */
#[Fillable(['type', 'title', 'category_id', 'document', 'body_text', 'published_at'])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, SoftDeletes;

    public const QUESTION = 'question';

    public const CONTRIBUTION = 'contribution';

    public const TYPE_LABELS = [self::QUESTION => 'Pregunta', self::CONTRIBUTION => 'Aporte'];

    protected function casts(): array
    {
        return ['document' => 'array', 'edited_at' => 'datetime', 'published_at' => 'datetime', 'pinned_until' => 'datetime', 'pin_duration_hours' => 'integer', 'hidden_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post): void {
            if (blank($post->slug)) {
                $post->slug = static::uniqueSlug((string) $post->title, $post->exists ? $post->getKey() : null);
            }
        });
    }

    public static function uniqueSlug(string $title, int|string|null $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'publicacion';
        $slug = $base;
        $suffix = 2;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null): ?Model
    {
        return $this->newQuery()
            ->where('slug', $value)
            ->when(is_numeric($value), fn (Builder $query) => $query->orWhere('id', $value))
            ->firstOrFail();
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /** @return HasMany<Answer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->threadComments()->whereNull('answer_id');
    }

    /** @return HasMany<Comment, $this> */
    public function threadComments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<Comment, $this> */
    public function visibleThreadComments(): HasMany
    {
        return $this->threadComments()->visible();
    }

    /** @return HasMany<Comment, $this> */
    public function markedComments(): HasMany
    {
        return $this->threadComments()->where('comments.is_answer', true)->visible();
    }

    /** @return BelongsToMany<Answer, $this> */
    public function acceptedAnswers(): BelongsToMany
    {
        return $this->belongsToMany(Answer::class, 'accepted_solutions')->whereNull('answers.hidden_at');
    }

    /** @return BelongsToMany<User, $this> */
    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_likes');
    }

    /** @return BelongsToMany<User, $this> */
    public function bookmarks(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bookmarks');
    }

    /** @param Builder<Post> $query */
    #[Scope]
    protected function forListing(Builder $query, ?User $author = null): void
    {
        $query->select([
            'id', 'author_id', 'category_id', 'type', 'title', 'slug', 'body_text', 'published_at', 'pinned_until', 'pin_duration_hours', 'closed_at', 'created_at',
        ])->with([
            'category' => fn ($category) => $category->select(['id', 'name', 'slug']),
            'tags' => fn ($tags) => $tags->select(['tags.id', 'tags.name', 'tags.key']),
        ])->withCount(['likes', 'markedComments as answers_count']);

        if ($author === null) {
            $query->with(['author' => fn ($users) => $users->select(User::CARD_COLUMNS)->with('roles')]);
        } else {
            $query->whereBelongsTo($author, 'author');
        }
    }

    /** @param Builder<Post> $query */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->whereNotNull('posts.published_at')->whereNull('posts.hidden_at');
    }

    public function isVisible(): bool
    {
        return $this->published_at !== null && $this->hidden_at === null && ! $this->trashed();
    }

    public function isOpen(): bool
    {
        return $this->isVisible() && $this->closed_at === null;
    }
}

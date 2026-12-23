<?php

namespace App\Actions;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ClassifyPost
{
    public function __construct(private ModerationLog $log) {}

    /**
     * @param  list<int|string>  $tags
     */
    public function apply(User $actor, int $id, int $category, array $tags, string $reason): void
    {
        Gate::forUser($actor)->authorize('moderate', User::class);

        DB::transaction(function () use ($actor, $id, $category, $tags, $reason): void {
            $post = Post::withTrashed()->lockForUpdate()->findOrFail($id);
            $this->check($post, $category, $tags);
            $post->category_id = $category;
            $post->save();
            $post->tags()->sync($tags);
            $this->log->record($actor, 'post', $id, 'classify', $reason);
        }, 3);
    }

    /** @param list<int|string> $tags */
    public function check(Post $post, int $category, array $tags): void
    {
        $record = Category::lockForUpdate()->find($category);
        if (! $record || (! $record->is_active && $record->id !== $post->category_id)) {
            throw ValidationException::withMessages(['category_id' => 'Selecciona una categoría activa.']);
        }

        $previous = $post->exists ? $post->tags()->pluck('tags.id')->all() : [];
        $selected = Tag::whereKey($tags)->orderBy('id')->lockForUpdate()->get();
        if ($selected->count() !== count($tags)
            || $selected->contains(fn (Tag $tag): bool => ! $tag->is_active && ! in_array($tag->id, $previous, true))) {
            throw ValidationException::withMessages(['tags' => 'Selecciona etiquetas disponibles.']);
        }
    }
}

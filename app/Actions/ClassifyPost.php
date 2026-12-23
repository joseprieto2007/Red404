<?php

namespace App\Actions;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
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

    public function categoryForPublication(string $value): Category
    {
        $name = Str::squish($value);
        $slug = Str::slug($name);
        if ($slug === '' || strlen($slug) > 100 || ! $this->isCatalogName($name)) {
            throw ValidationException::withMessages(['category_name' => 'Escribe un nombre válido para la categoría.']);
        }

        $exact = Category::where('slug', $slug)->first();
        if ($exact !== null) {
            return $exact;
        }

        $catalog = Category::select(['id', 'name', 'slug', 'is_active'])->orderBy('id')->lockForUpdate()->get();
        $exact = $catalog->firstWhere('slug', $slug);
        if ($exact !== null) {
            return $exact;
        }

        $similar = $catalog->filter(fn (Category $category): bool => strlen($slug) >= 8
            && levenshtein($slug, $category->slug) === 1
            && Str::matchAll('/[0-9]+/', $slug)->all() === Str::matchAll('/[0-9]+/', $category->slug)->all());
        if ($similar->count() > 1) {
            throw ValidationException::withMessages(['category_name' => 'Hay varias categorías parecidas. Elige una de la lista o escribe un nombre más específico.']);
        }

        return $similar->first() ?? Category::create(['slug' => $slug, 'name' => $name, 'is_active' => true]);
    }

    /**
     * @param  list<int|string>  $selected
     * @return list<int>
     */
    public function tagsForPublication(array $selected, string $text): array
    {
        $names = array_values(array_filter(array_map(Str::squish(...), explode(',', $text)), fn (string $name): bool => $name !== ''));
        if (count($names) > 5) {
            throw ValidationException::withMessages(['tag_names' => 'Puedes añadir hasta cinco etiquetas por publicación.']);
        }

        sort($names, SORT_STRING | SORT_FLAG_CASE);
        $ids = array_map(intval(...), $selected);
        foreach ($names as $name) {
            $key = Str::lower($name);
            if (mb_strlen($name) > 80 || mb_strlen($key) > 80 || ! $this->isCatalogName($name)) {
                throw ValidationException::withMessages(['tag_names' => 'Cada etiqueta debe tener un nombre válido de hasta 80 caracteres.']);
            }

            $ids[] = Tag::query()->lockForUpdate()->firstOrCreate(['key' => $key], ['name' => $name, 'is_active' => true])->id;
        }

        $ids = array_values(array_unique($ids));
        if (count($ids) < 1 || count($ids) > 5) {
            throw ValidationException::withMessages(['tags' => 'Selecciona o añade entre una y cinco etiquetas distintas.']);
        }

        return $ids;
    }

    private function isCatalogName(string $name): bool
    {
        return preg_match('/[\p{L}\p{N}]/u', $name) === 1 && preg_match('/[\p{Cc}\p{Cf}<>]/u', $name) === 0;
    }
}

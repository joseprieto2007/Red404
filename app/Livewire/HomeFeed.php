<?php

namespace App\Livewire;

use App\Http\Controllers\PostController;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class HomeFeed extends Component
{
    use WithPagination;

    /** @var list<string> */
    private const HOME_CATEGORY_SLUGS = [
        'programacion-general',
        'desarrollo-web',
        'desarrollo-movil',
        'bases-de-datos',
        'algoritmos',
        'seguridad',
        'herramientas-de-desarrollo',
        'otra',
    ];

    private const POPULAR_CATEGORY_POSTS = 3;

    #[Url(as: 'q', except: '')]
    public string $q = '';

    #[Url(as: 'category', except: '')]
    public string $category = '';

    #[Url(as: 'tag', except: '')]
    public string $tag = '';

    #[Url(as: 'type', except: '')]
    public string $type = '';

    #[Url(as: 'filter', except: 'recent')]
    public string $filter = 'recent';

    public function updated(string $property): void
    {
        if (in_array($property, ['q', 'category', 'tag', 'type', 'filter'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['q', 'category', 'tag', 'type', 'filter']);
        $this->resetPage();
    }

    public function paginationView(): string
    {
        return 'pagination.livewire-red404';
    }

    public function toggleCategory(string $slug): void
    {
        $selected = array_values(array_filter(explode(',', $this->category)));

        if (in_array($slug, $selected, true)) {
            $selected = array_values(array_diff($selected, [$slug]));
        } else {
            $selected[] = $slug;
        }

        $this->category = implode(',', $selected);
        $this->resetPage();
    }

    public function toggleType(string $type): void
    {
        $selected = array_values(array_filter(explode(',', $this->type)));

        if (in_array($type, $selected, true)) {
            $selected = array_values(array_diff($selected, [$type]));
        } else {
            $selected[] = $type;
        }

        $this->type = implode(',', $selected);
        $this->resetPage();
    }

    public function render(): View
    {
        $q = trim($this->q);
        $category = trim($this->category);
        $selectedCategories = array_values(array_filter(explode(',', $category)));
        $tag = trim($this->tag);
        $type = trim($this->type);
        $selectedTypes = array_values(array_filter(explode(',', $type)));
        $filter = array_key_exists($this->filter, PostController::FILTERS) ? $this->filter : 'recent';

        $query = Post::visible()->select([
            'id', 'author_id', 'category_id', 'type', 'title', 'body_text', 'published_at', 'pinned_until', 'closed_at', 'created_at',
        ])->with([
            'author' => fn ($author) => $author->select(User::CARD_COLUMNS),
            'category' => fn ($category) => $category->select(['id', 'name', 'slug']),
            'tags' => fn ($tags) => $tags->select(['tags.id', 'tags.name', 'tags.key']),
        ])
            ->withCount(['likes', 'markedComments as answers_count']);

        if ($q !== '') {
            $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $query->where(fn (Builder $match) => $match
                ->whereRaw("title LIKE ? ESCAPE '!'", [$search])
                ->orWhereRaw("body_text LIKE ? ESCAPE '!'", [$search])
                ->orWhereHas('category', fn (Builder $category) => $category->whereRaw("name LIKE ? ESCAPE '!'", [$search]))
                ->orWhereHas('tags', fn (Builder $tag) => $tag->whereRaw("name LIKE ? ESCAPE '!'", [$search])));
        }

        if ($selectedCategories !== []) {
            $query->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->whereIn('slug', $selectedCategories));
        }
        if ($tag !== '') {
            $query->whereHas('tags', fn (Builder $tagQuery) => $tagQuery->where('key', $tag));
        }
        if ($selectedTypes !== []) {
            $query->whereIn('type', $selectedTypes);
        }
        if (in_array($filter, ['unresolved', 'unanswered'], true)) {
            $query->where('type', Post::QUESTION);
        }

        match ($filter) {
            'liked' => $query->orderByDesc('likes_count'),
            'resolved' => $query->whereHas('markedComments'),
            'unresolved' => $query->whereDoesntHave('markedComments'),
            'unanswered' => $query->whereDoesntHave('markedComments'),
            'contributions' => $query->where('type', Post::CONTRIBUTION),
            default => $query,
        };

        if (in_array($filter, ['all', 'recent'], true)) {
            $query->orderByRaw('CASE WHEN pinned_until > ? THEN 0 ELSE 1 END', [now()]);
        }

        return view('livewire.home-feed', [
            'posts' => $query->latest()->orderByDesc('id')->paginate(25),
            'categories' => Category::query()
                ->where('is_active', true)
                ->withCount(['posts' => fn (Builder $posts) => $posts
                    ->whereNotNull('posts.published_at')
                    ->whereNull('posts.hidden_at')])
                ->orderBy('name')
                ->get(['id', 'slug', 'name'])
                ->filter(fn (Category $category): bool => in_array($category->slug, self::HOME_CATEGORY_SLUGS, true)
                    || $category->posts_count >= self::POPULAR_CATEGORY_POSTS)
                ->values(),
            'typeCounts' => [
                Post::QUESTION => Post::visible()->where('type', Post::QUESTION)->count(),
                Post::CONTRIBUTION => Post::visible()->where('type', Post::CONTRIBUTION)->count(),
            ],
            'filters' => PostController::FILTERS,
            'filter' => $filter,
            'selectedCategories' => $selectedCategories,
            'selectedTypes' => $selectedTypes,
            'criteria' => array_filter(['q' => $q, 'category' => $category, 'tag' => $tag, 'type' => $type], fn (string $value) => $value !== ''),
        ]);
    }
}

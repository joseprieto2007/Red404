<?php

namespace App\Livewire;

use App\Http\Controllers\PostController;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class HomeFeed extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $q = '';

    #[Url(as: 'category', except: '')]
    public string $category = '';

    #[Url(as: 'tag', except: '')]
    public string $tag = '';

    #[Url(as: 'filter', except: 'recent')]
    public string $filter = 'recent';

    public function updated(string $property): void
    {
        if (in_array($property, ['q', 'category', 'tag', 'filter'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['q', 'category', 'tag', 'filter']);
        $this->resetPage();
    }

    public function render(): View
    {
        $q = trim($this->q);
        $category = trim($this->category);
        $tag = trim($this->tag);
        $filter = array_key_exists($this->filter, PostController::FILTERS) ? $this->filter : 'recent';

        $query = Post::visible()->select([
            'id', 'author_id', 'category_id', 'type', 'title', 'body_text', 'closed_at', 'created_at',
        ])->with(['author', 'category', 'tags'])
            ->withExists(['acceptedAnswers'])
            ->withCount(['likes', 'answers' => fn (Builder $answers) => $answers->whereNull('answers.hidden_at'),
                'comments' => fn (Builder $comments) => $comments->whereNull('comments.hidden_at')]);
        if (Auth::check()) {
            $query->withExists(['likes as liked' => fn (Builder $likes) => $likes->whereKey(Auth::id())]);
        }

        if ($q !== '') {
            $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $query->where(fn (Builder $match) => $match
                ->whereRaw("title LIKE ? ESCAPE '!'", [$search])
                ->orWhereRaw("body_text LIKE ? ESCAPE '!'", [$search])
                ->orWhereHas('category', fn (Builder $category) => $category->whereRaw("name LIKE ? ESCAPE '!'", [$search]))
                ->orWhereHas('tags', fn (Builder $tag) => $tag->whereRaw("name LIKE ? ESCAPE '!'", [$search])));
        }

        if ($category !== '') {
            $query->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('slug', $category));
        }
        if ($tag !== '') {
            $query->whereHas('tags', fn (Builder $tagQuery) => $tagQuery->where('key', $tag));
        }
        if (in_array($filter, ['resolved', 'unresolved', 'unanswered'], true)) {
            $query->where('type', Post::QUESTION);
        }

        match ($filter) {
            'liked' => $query->orderByDesc('likes_count'),
            'resolved' => $query->whereHas('acceptedAnswers'),
            'unresolved' => $query->whereDoesntHave('acceptedAnswers'),
            'unanswered' => $query->whereDoesntHave('answers', fn (Builder $answers) => $answers->whereNull('answers.hidden_at')),
            'contributions' => $query->where('type', Post::CONTRIBUTION),
            default => $query,
        };

        return view('livewire.home-feed', [
            'posts' => $query->latest()->orderByDesc('id')->paginate(20),
            'categories' => Category::orderBy('name')->get(),
            'filters' => PostController::FILTERS,
            'filter' => $filter,
            'criteria' => array_filter(['q' => $q, 'category' => $category, 'tag' => $tag], fn (string $value) => $value !== ''),
        ]);
    }
}

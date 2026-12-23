<?php

namespace App\Http\Controllers;

use App\Actions\Thread;
use App\Http\Requests\SavePostRequest;
use App\Models\Answer;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Support\RichDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PostController extends Controller
{
    public const FILTERS = [
        'recent' => 'Recientes',
        'liked' => 'Más valoradas',
        'unresolved' => 'Sin resolver',
        'unanswered' => 'Sin respuestas',
        'resolved' => 'Resueltas',
        'contributions' => 'Aportes',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:100'],
            'tag' => ['nullable', 'string', 'max:80'],
            'filter' => ['nullable', Rule::in(array_keys(self::FILTERS))],
        ]);
        $filter = $filters['filter'] ?? 'recent';

        $query = Post::visible()->select([
            'id', 'author_id', 'category_id', 'type', 'title', 'closed_at', 'created_at',
        ])->with(['author', 'category', 'tags'])
            ->withExists(['acceptedAnswers'])
            ->withCount(['likes', 'answers' => fn (Builder $answers) => $answers->whereNull('answers.hidden_at'),
                'comments' => fn (Builder $comments) => $comments->whereNull('comments.hidden_at')]);

        if (isset($filters['q'])) {
            $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(fn (Builder $match) => $match
                ->whereRaw("title LIKE ? ESCAPE '!'", [$search])
                ->orWhereRaw("body_text LIKE ? ESCAPE '!'", [$search])
                ->orWhereHas('category', fn (Builder $category) => $category->whereRaw("name LIKE ? ESCAPE '!'", [$search]))
                ->orWhereHas('tags', fn (Builder $tag) => $tag->whereRaw("name LIKE ? ESCAPE '!'", [$search])));
        }

        if (isset($filters['category'])) {
            $query->whereHas('category', fn (Builder $category) => $category->where('slug', $filters['category']));
        }
        if (isset($filters['tag'])) {
            $query->whereHas('tags', fn (Builder $tag) => $tag->where('key', $filters['tag']));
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

        return view('welcome', [
            'posts' => $query->latest()->orderByDesc('id')->paginate(20)->withQueryString(),
            'filters' => self::FILTERS,
            'filter' => $filter,
            'criteria' => $filters,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Post $post, RichDocument $documents): View
    {
        abort_unless($post->isVisible(), 404);

        return $this->discussion($request, $post, $documents);
    }

    public function answer(Request $request, Post $post, int $answer, RichDocument $documents, Thread $threads): View
    {
        abort_unless($post->isVisible(), 404);

        return $this->discussion($request, $post, $documents, $threads->answer($post, $answer));
    }

    private function discussion(Request $request, Post $post, RichDocument $documents, ?Answer $focus = null): View
    {
        $user = $request->user();
        $post->load(['author', 'category', 'tags', 'acceptedAnswers'])->loadCount('likes');
        $accepted = $post->acceptedAnswers->first()?->id;
        $answerQuery = $post->answers()->visible()->with('author')->withCount([
            'likes', 'comments' => fn (Builder $comments) => $comments->whereNull('comments.hidden_at'),
        ]);
        if ($user) {
            $answerQuery->withExists(['likes as liked' => fn (Builder $likes) => $likes->whereKey($user->id)]);
        }
        if ($accepted !== null) {
            $answerQuery->orderByRaw('CASE WHEN answers.id = ? THEN 0 ELSE 1 END', [$accepted]);
        }

        $answers = $focus
            ? $answerQuery->whereKey($focus->id)->get()
            : $answerQuery->oldest()->orderBy('id')->paginate(15, pageName: 'respuestas')->withQueryString();

        return view('posts.show', [
            'post' => $post,
            'rendered' => $documents->render($post->document),
            'liked' => $user && $post->likes()->whereKey($user->id)->exists(),
            'saved' => $user && $post->bookmarks()->whereKey($user->id)->exists(),
            'answers' => $answers,
            'accepted' => $accepted,
            'focus' => $focus,
            'comments' => ($focus ? $focus->comments() : $post->comments())->visible()->with('author')
                ->latest()->orderByDesc('id')->paginate(15, pageName: 'comentarios')->withQueryString()->fragment('comentarios'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Post);
    }

    public function edit(Post $post): View
    {
        Gate::authorize('update', $post);

        return $this->form($post);
    }

    public function store(SavePostRequest $request, RichDocument $documents): RedirectResponse
    {
        return $this->save($request, $documents, new Post);
    }

    public function update(SavePostRequest $request, Post $post, RichDocument $documents): RedirectResponse
    {
        return $this->save($request, $documents, $post);
    }

    public function destroy(Post $post): RedirectResponse
    {
        DB::transaction(function () use ($post): void {
            $locked = Post::lockForUpdate()->findOrFail($post->id);
            Gate::authorize('delete', $locked);
            $locked->delete();
        }, 3);

        return redirect()->route('home')->with('status', 'Se retiró la publicación.');
    }

    private function save(SavePostRequest $request, RichDocument $documents, Post $post): RedirectResponse
    {
        $input = $request->validated();
        $body = $documents->parse($input['document']);
        $user = $request->user();

        $saved = DB::transaction(function () use ($post, $user, $input, $body, $documents): Post {
            $record = $post->exists ? Post::lockForUpdate()->findOrFail($post->id) : new Post;
            if ($record->exists) {
                Gate::authorize('update', $record);
            }

            $category = Category::whereKey($input['category_id'])->lockForUpdate()->first();
            if (! $category || (! $category->is_active && $category->id !== $record->category_id)) {
                throw ValidationException::withMessages(['category_id' => 'Selecciona una categoría activa.']);
            }
            $previousTags = $record->exists ? $record->tags()->pluck('tags.id')->all() : [];
            $tags = Tag::whereKey($input['tags'])->orderBy('id')->lockForUpdate()->get();
            if ($tags->count() !== count($input['tags'])
                || $tags->contains(fn (Tag $tag): bool => ! $tag->is_active && ! in_array($tag->id, $previousTags, true))) {
                throw ValidationException::withMessages(['tags' => 'Selecciona etiquetas disponibles.']);
            }

            $record->fill([
                'category_id' => $category->id,
                'title' => $input['title'],
                'document' => $body['document'],
                'body_text' => $body['text'],
            ]);
            if (! $record->exists) {
                $record->author()->associate($user);
                $record->type = $input['type'];
            } elseif ($record->isDirty() || array_diff($input['tags'], $previousTags) !== [] || array_diff($previousTags, $input['tags']) !== []) {
                $record->edited_at = now();
            }
            $record->save();
            $record->tags()->sync($input['tags']);
            $documents->validateMedia($body['media'], $user, $record, attach: true);

            return $record;
        }, 3);

        return redirect()->route('posts.show', $saved)->with('status', 'Se guardó la publicación.');
    }

    private function form(Post $post): View
    {
        $selected = $post->exists ? $post->tags()->pluck('tags.id')->all() : [];

        return view('posts.form', [
            'post' => $post,
            'categories' => Category::where('is_active', true)->orWhere('id', $post->category_id)->orderBy('name')->get(),
            'tags' => Tag::where('is_active', true)->orWhereIn('id', $selected)->orderBy('name')->get(),
            'selectedTags' => $selected,
        ]);
    }
}

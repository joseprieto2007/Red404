<?php

namespace App\Http\Controllers;

use App\Actions\ClassifyPost;
use App\Actions\Thread;
use App\Http\Requests\SavePostRequest;
use App\Models\Answer;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Support\RichDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(private ClassifyPost $classification) {}

    public const FILTERS = [
        'recent' => 'Recientes',
        'liked' => 'Más valoradas',
        'unresolved' => 'Sin resolver',
        'unanswered' => 'Sin respuestas',
        'resolved' => 'Resueltas',
        'contributions' => 'Aportes',
    ];

    public function index(): View
    {
        return view('welcome');
    }

    public function show(Post $post, RichDocument $documents): View
    {
        abort_unless($post->isVisible(), 404);

        return $this->discussion($post, $documents);
    }

    public function answer(Post $post, int $answer, RichDocument $documents, Thread $threads): View
    {
        abort_unless($post->isVisible(), 404);

        return $this->discussion($post, $documents, $threads->answer($post, $answer));
    }

    private function discussion(Post $post, RichDocument $documents, ?Answer $focus = null): View
    {
        $post->load(['author', 'category', 'tags', 'acceptedAnswers']);

        return view('posts.show', [
            'post' => $post,
            'rendered' => $documents->render($post->document),
            'focus' => $focus,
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

            $category = isset($input['category_name'])
                ? $this->classification->categoryForPublication($input['category_name'])->id
                : (int) $input['category_id'];
            $tags = $this->classification->tagsForPublication($input['tags'] ?? [], $input['tag_names'] ?? '');
            $this->classification->check($record, $category, $tags);
            $previousTags = $record->exists ? $record->tags()->pluck('tags.id')->all() : [];

            $record->fill([
                'category_id' => $category,
                'title' => $input['title'],
                'document' => $body['document'],
                'body_text' => $body['text'],
            ]);
            if (! $record->exists) {
                $record->author()->associate($user);
                $record->type = $input['type'];
            } elseif ($record->isDirty() || array_diff($tags, $previousTags) !== [] || array_diff($previousTags, $tags) !== []) {
                $record->edited_at = now();
            }
            $record->save();
            $record->tags()->sync($tags);
            $documents->validateMedia($body['media'], $user, $record, attach: true);

            return $record;
        }, 3);

        $status = 'Se guardó la publicación.';
        if (isset($input['category_name']) && $saved->category->name !== $input['category_name']) {
            $status .= ' Categoría seleccionada: '.$saved->category->name.'.';
        }

        return redirect()->route('posts.show', $saved)->with('status', $status);
    }

    private function form(Post $post): View
    {
        $post->loadMissing('category');
        $selected = $post->exists ? $post->tags()->pluck('tags.id')->all() : [];

        return view('posts.form', [
            'post' => $post,
            'categories' => Category::where('is_active', true)->orWhere('id', $post->category_id)->orderBy('name')->get(),
            'tags' => Tag::where('is_active', true)->orWhereIn('id', $selected)->orderBy('name')->get(),
            'selectedTags' => $selected,
        ]);
    }
}

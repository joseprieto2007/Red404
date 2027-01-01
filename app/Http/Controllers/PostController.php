<?php

namespace App\Http\Controllers;

use App\Actions\ClassifyPost;
use App\Actions\EvaluateBadgeConditions;
use App\Actions\ForumNotifications;
use App\Actions\ModerationLog;
use App\Actions\Thread;
use App\Http\Requests\SavePostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\RichDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(
        private ClassifyPost $classification,
        private ForumNotifications $notifications,
        private EvaluateBadgeConditions $badgeConditions,
    ) {}

    public const FILTERS = [
        'all' => 'Todos',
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

    public function show(Post $post, RichDocument $documents): View|RedirectResponse
    {
        $requestedPostSegment = collect(explode('/', request()->path()))->last();
        if ($requestedPostSegment !== $post->slug) {
            return redirect()->route('posts.show', $post);
        }

        abort_unless($post->isVisible(), 404);
        if (request()->user() !== null) {
            $this->notifications->readForPost(request()->user(), $post);
        }

        return $this->discussion($post, $documents);
    }

    public function answer(Post $post, int $answer, Thread $threads): RedirectResponse
    {
        abort_unless($post->isVisible(), 404);
        if (request()->user() !== null) {
            $this->notifications->readForPost(request()->user(), $post);
        }
        $threads->answer($post, $answer);

        return redirect()->to(route('posts.show', $post).'#comentarios');
    }

    private function discussion(Post $post, RichDocument $documents): View
    {
        $post->load([
            'author' => fn ($author) => $author->select(User::CARD_COLUMNS),
            'category' => fn ($category) => $category->select(['id', 'name', 'slug']),
            'tags' => fn ($tags) => $tags->select(['tags.id', 'tags.name', 'tags.key']),
        ])->loadCount(['markedComments as answers_count']);

        return view('posts.show', [
            'post' => $post,
            'rendered' => $documents->render($post->document),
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

    public function destroy(Request $request, Post $post, ModerationLog $log): RedirectResponse
    {
        $input = $request->validate(['reason' => ['required', 'string', 'max:1500']]);

        DB::transaction(function () use ($post): void {
            $locked = Post::lockForUpdate()->findOrFail($post->id);
            Gate::authorize('delete', $locked);
            $locked->forceDelete();
        }, 3);
        $log->record($request->user(), 'post', $post->id, 'delete', $input['reason']);

        return redirect()->route('home')->with('status', 'La publicación fue eliminada definitivamente.');
    }

    public function toggleParticipation(Request $request, Post $post, ModerationLog $log): RedirectResponse
    {
        $input = $request->validate(['participation' => ['required', Rule::in(['open', 'closed'])]]);
        Gate::authorize('toggleParticipation', $post);

        $isClosed = $input['participation'] === 'closed';
        $post->forceFill(['closed_at' => $isClosed ? now() : null])->save();
        $log->record($request->user(), 'post', $post->id, $isClosed ? 'close' : 'reopen', $isClosed ? 'Participación cerrada por el propietario.' : 'Participación reabierta por el propietario.');

        return back()->with('status', $isClosed ? 'La participación fue cerrada.' : 'La participación fue reabierta.');
    }

    private function save(SavePostRequest $request, RichDocument $documents, Post $post): RedirectResponse
    {
        $input = $request->validated();
        $body = $documents->parse($input['document']);
        $user = $request->user();
        $wasPublished = $post->exists && $post->published_at !== null;

        $saved = DB::transaction(function () use ($post, $user, $input, $body, $documents): Post {
            $record = $post->exists ? Post::lockForUpdate()->findOrFail($post->id) : new Post;
            if ($record->exists) {
                Gate::authorize('update', $record);
            }

            $category = isset($input['category_name'])
                ? $this->classification->categoryForPublication($input['category_name'])->id
                : (int) $input['category_id'];
            $tags = $this->classification->tagsForPublication($input['tag_names'] ?? []);
            $this->classification->check($record, $category, $tags);
            $previousTags = $record->exists ? $record->tags()->pluck('tags.id')->all() : [];

            $record->fill([
                'category_id' => $category,
                'title' => $input['title'],
                'document' => $body['document'],
                'body_text' => $body['text'],
                'published_at' => $input['status'] === 'published'
                    ? ($record->published_at ?? now())
                    : null,
            ]);
            $record->forceFill([
                'closed_at' => $input['status'] === 'published' && $input['participation'] === 'closed'
                    ? ($record->closed_at ?? now())
                    : null,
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

        $status = $input['status'] === 'draft' ? 'Se guardó el borrador.' : 'Se guardó la publicación.';
        if ($input['status'] === 'published' && ! $wasPublished) {
            $this->notifications->sendToFollowers($user, $saved);
            $this->badgeConditions->forUser($user, ['posts_count', 'questions_count', 'contributions_count']);
        }
        if ($input['status'] === 'draft') {
            return redirect()->route('users.show', ['user' => $user->username, 'tab' => 'drafts'])->with('status', $status);
        }
        if (isset($input['category_name']) && $saved->category->name !== $input['category_name']) {
            $status .= ' Categoría seleccionada: '.$saved->category->name.'.';
        }

        return redirect()->route('posts.show', $saved)->with('status', $status);
    }

    private function form(Post $post): View
    {
        $post->loadMissing(['category', 'tags']);

        return view('posts.form', [
            'post' => $post,
            'categories' => Category::where('is_active', true)->orWhere('id', $post->category_id)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}

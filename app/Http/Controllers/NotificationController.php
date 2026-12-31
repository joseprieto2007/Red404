<?php

namespace App\Http\Controllers;

use App\Actions\ForumNotifications;
use App\Models\Answer;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(private ForumNotifications $notifications) {}

    public function index(Request $request): View
    {
        $notifications = $this->notifications->visible($request->user())
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();
        $items = $notifications->getCollection();
        $actors = User::query()
            ->with('roles')
            ->findMany($items->pluck('data.actor_id')->filter()->unique(), User::CARD_COLUMNS)
            ->keyBy('id');
        $missingActors = $items->reject(fn (DatabaseNotification $item): bool => $actors->has($item->data['actor_id'] ?? null));
        $answerAuthors = Answer::query()
            ->with('author.roles')
            ->findMany($missingActors->pluck('data.answer_id')->filter()->unique(), ['id', 'author_id'])
            ->mapWithKeys(fn (Answer $answer): array => [$answer->id => $answer->author]);
        $commentAuthors = Comment::query()
            ->with('author.roles')
            ->findMany($missingActors->pluck('data.comment_id')->filter()->unique(), ['id', 'author_id'])
            ->mapWithKeys(fn (Comment $comment): array => [$comment->id => $comment->author]);
        $postAuthors = Post::query()->with('author.roles')
            ->findMany($missingActors->where('type', 'followed-post')->pluck('data.post_id')->filter()->unique(), ['id', 'author_id'])
            ->mapWithKeys(fn (Post $post): array => [$post->id => $post->author]);
        $postTitles = Post::query()->findMany($items->whereNull('data.post_title')->pluck('data.post_id')->filter()->unique(), ['id', 'title'])
            ->pluck('title', 'id');
        $notifications->through(function (DatabaseNotification $notification) use ($actors, $answerAuthors, $commentAuthors, $postAuthors): array {
            $data = $notification->data;
            $actor = $actors->get($data['actor_id'] ?? null);
            $actor ??= isset($data['answer_id']) ? $answerAuthors->get($data['answer_id']) : null;
            $actor ??= isset($data['comment_id']) ? $commentAuthors->get($data['comment_id']) : null;
            $actor ??= $notification->type === 'followed-post' && isset($data['post_id'])
                ? $postAuthors->get($data['post_id'])
                : null;

            return [
                'notification' => $notification,
                'actor' => $actor,
                'unread' => $notification->read_at === null,
            ];
        });

        return view('notifications.index', [
            'notifications' => $notifications,
            'labels' => ForumNotifications::LABELS,
            'postTitles' => $postTitles,
        ]);
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $record = $this->notifications->visible($request->user())->findOrFail($notification);
        $query = $this->notifications->visible($request->user())
            ->whereKey($record->id);
        $query->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $this->notifications->visible($request->user())->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }

    public function readSelected(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'selected' => ['required', 'array', 'list', 'min:1'],
            'selected.*' => ['required', 'uuid'],
        ]);

        $this->notifications->visible($request->user())
            ->whereIn('id', $input['selected'])
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back();
    }
}

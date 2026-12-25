<?php

namespace App\Http\Controllers;

use App\Actions\ForumNotifications;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function __construct(private ForumNotifications $notifications) {}

    public function __invoke(Request $request, User $user): View
    {
        $tab = $request->query('tab');
        $tab = in_array($tab, ['posts', 'drafts', 'answers', 'solutions', 'saved', 'likes'], true) ? $tab : 'posts';

        return $this->showProfile($request, $user, $tab);
    }

    public function saved(Request $request): View
    {
        return $this->showProfile($request, $request->user(), 'saved');
    }

    public function follow(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'No puedes seguir tu propio perfil.');

        $request->user()->following()->syncWithoutDetaching($user->id);

        return back()->with('status', 'Ahora sigues a @'.$user->username.'.');
    }

    public function unfollow(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'No puedes dejar de seguir tu propio perfil.');

        $request->user()->following()->detach($user->id);

        return back()->with('status', 'Dejaste de seguir a @'.$user->username.'.');
    }

    public function toggleFollowNotifications(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'No puedes cambiar las notificaciones de tu propio perfil.');

        $enabled = $request->boolean('enabled');
        $updated = $request->user()->following()->whereKey($user->id)->updateExistingPivot($user->id, [
            'notifications_enabled' => $enabled,
        ]);
        abort_unless($updated > 0, 404);

        return back()->with('status', $enabled
            ? 'Activaste las notificaciones de @'.$user->username.'.'
            : 'Desactivaste las notificaciones de @'.$user->username.'.');
    }

    private function showProfile(Request $request, User $user, string $tab): View
    {
        $isOwnProfile = $request->user()?->is($user) ?? false;
        abort_if(in_array($tab, ['drafts', 'saved', 'likes'], true) && ! $isOwnProfile, 404);
        $user->loadCount('followers');
        $following = ! $isOwnProfile
            ? $request->user()?->following()->whereKey($user->id)->first()
            : null;
        $isFollowing = $following !== null;

        $counts = [
            'posts' => Post::visible()->where('author_id', $user->id)->count(),
            'answers' => Comment::visible()->where('author_id', $user->id)->count(),
            'solutions' => Comment::visible()->where('author_id', $user->id)->where('is_answer', true)->count(),
        ];

        if ($isOwnProfile) {
            $counts['drafts'] = Post::query()
                ->where('author_id', $user->id)
                ->whereNull('published_at')
                ->count();
            $counts['saved'] = Post::visible()
                ->whereHas('bookmarks', fn (Builder $users) => $users->whereKey($user->id))
                ->count();
            $counts['likes'] = Post::visible()
                ->whereHas('likes', fn (Builder $users) => $users->whereKey($user->id))
                ->count();
        }

        if ($tab === 'posts') {
            $items = Post::visible()->whereBelongsTo($user, 'author')
                ->with($this->postRelations())
                ->withCount(['likes', 'markedComments as answers_count'])
                ->latest()->orderByDesc('id')->paginate(15)->withQueryString();
        } elseif ($tab === 'drafts') {
            $items = Post::query()->whereBelongsTo($user, 'author')->whereNull('published_at')
                ->with($this->postRelations())
                ->withCount(['likes', 'markedComments as answers_count'])
                ->latest()->orderByDesc('id')->paginate(15)->withQueryString();
        } elseif (in_array($tab, ['saved', 'likes'], true)) {
            $items = Post::visible()
                ->when($tab === 'saved', fn (Builder $posts) => $posts->whereHas('bookmarks', fn (Builder $users) => $users->whereKey($user->id)))
                ->when($tab === 'likes', fn (Builder $posts) => $posts->whereHas('likes', fn (Builder $users) => $users->whereKey($user->id)))
                ->with($this->postRelations())
                ->withCount(['likes', 'markedComments as answers_count'])
                ->latest()->orderByDesc('id')->paginate(20)->withQueryString();
        } else {
            $commentQuery = Comment::visible()->where('author_id', $user->id)
                ->with(['post' => fn ($post) => $post->select(['id', 'title'])]);
            if ($tab === 'solutions') {
                $commentQuery->where('is_answer', true);
            }
            $items = $commentQuery->latest()->orderByDesc('id')->paginate(15)->withQueryString();
        }

        return view('users.show', [
            'user' => $user,
            'tab' => $tab,
            'counts' => $counts,
            'items' => $items,
            'isOwnProfile' => $isOwnProfile,
            'isFollowing' => (bool) $isFollowing,
            'followNotificationsEnabled' => (bool) ($following?->pivot?->notifications_enabled ?? false),
            'unreadNotifications' => $request->user()
                ? $this->notifications->visible($request->user())->whereNull('read_at')->count()
                : 0,
        ]);
    }

    /** @return array<string, \Closure> */
    private function postRelations(): array
    {
        return [
            'author' => fn ($author) => $author->select(User::CARD_COLUMNS),
            'category' => fn ($category) => $category->select(['id', 'name', 'slug']),
            'tags' => fn ($tags) => $tags->select(['tags.id', 'tags.name', 'tags.key']),
        ];
    }

    public function avatar(User $user): StreamedResponse
    {
        abort_unless($user->avatar_path && Storage::disk('local')->exists($user->avatar_path), 404);

        return Storage::disk('local')->response($user->avatar_path, headers: ['X-Content-Type-Options' => 'nosniff']);
    }
}

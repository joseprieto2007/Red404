<?php

namespace App\Http\Controllers;

use App\Actions\EvaluateBadgeConditions;
use App\Models\Post;
use App\Models\User;
use App\Support\AvatarThumbnail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function __invoke(Request $request, User $user): View
    {
        $tab = $request->query('tab');
        $tab = in_array($tab, ['posts', 'drafts', 'saved'], true) ? $tab : 'posts';

        return $this->showProfile($request, $user, $tab);
    }

    public function saved(Request $request): View
    {
        return $this->showProfile($request, $request->user(), 'saved');
    }

    public function follow(Request $request, User $user, EvaluateBadgeConditions $badgeConditions): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'No puedes seguir tu propio perfil.');

        $request->user()->following()->syncWithoutDetaching($user->id);
        $badgeConditions->forUser($user, ['followers_count']);

        return back()->with('status', 'Ahora sigues a @'.$user->username.'.');
    }

    public function unfollow(Request $request, User $user, EvaluateBadgeConditions $badgeConditions): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'No puedes dejar de seguir tu propio perfil.');

        $request->user()->following()->detach($user->id);
        $badgeConditions->forUser($user, ['followers_count']);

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
        abort_if(in_array($tab, ['drafts', 'saved'], true) && ! $isOwnProfile, 404);
        $user->loadCount('followers');
        $user->load(['badges' => fn ($badges) => $badges->withCount('users')->where('is_active', true)->orderBy('sort_order')->orderBy('id')]);
        $badgeCelebration = null;
        if ($isOwnProfile) {
            $unreadBadgeNotifications = $request->user()->notifications()
                ->where('type', 'badge-level')
                ->whereNull('read_at')
                ->latest('created_at')
                ->limit(20)
                ->get();

            foreach ($unreadBadgeNotifications as $badgeNotification) {
                $badge = $user->badges->firstWhere('id', $badgeNotification->data['badge_id'] ?? null);

                if ($badge === null) {
                    $badgeNotification->markAsRead();

                    continue;
                }

                $badgeCelebration = $badge;
                $badgeNotification->markAsRead();
                break;
            }
        }
        $following = ! $isOwnProfile
            ? $request->user()?->following()->whereKey($user->id)->first()
            : null;
        $isFollowing = $following !== null;

        $counts = [
            'posts' => Post::visible()->where('author_id', $user->id)->count(),
        ];

        if ($isOwnProfile) {
            $counts['drafts'] = Post::query()
                ->where('author_id', $user->id)
                ->whereNull('published_at')
                ->count();
            $counts['saved'] = Post::visible()
                ->whereHas('bookmarks', fn (Builder $users) => $users->whereKey($user->id))
                ->count();
        }

        if (in_array($tab, ['posts', 'drafts'], true)) {
            $posts = $tab === 'posts' ? Post::visible() : Post::query()->whereNull('published_at');
            $items = $posts->forListing($user)
                ->latest()->orderByDesc('id')->paginate(15, total: $counts[$tab] ?? null)->withQueryString();
            foreach ($items as $item) {
                $item->setRelation('author', $user);
            }
        } elseif ($tab === 'saved') {
            $items = Post::visible()
                ->whereHas('bookmarks', fn (Builder $users) => $users->whereKey($user->id))
                ->forListing()
                ->latest()->orderByDesc('id')->paginate(20, total: $counts[$tab])->withQueryString();
        } else {
            $items = Post::visible()
                ->forListing($user)
                ->latest()->orderByDesc('id')->paginate(15, total: $counts['posts'])->withQueryString();
        }

        return view('users.show', [
            'user' => $user,
            'tab' => $tab,
            'counts' => $counts,
            'items' => $items,
            'isOwnProfile' => $isOwnProfile,
            'isFollowing' => (bool) $isFollowing,
            'followNotificationsEnabled' => (bool) $following?->pivot->getAttribute('notifications_enabled'),
            'badgeCelebration' => $badgeCelebration,
        ]);
    }

    public function avatar(Request $request, User $user, AvatarThumbnail $thumbnail): StreamedResponse
    {
        abort_unless($user->avatar_path && Storage::disk('local')->exists($user->avatar_path), 404);

        $path = $user->avatar_path;
        $versioned = $request->query('v') === hash('xxh128', $path);
        if ($versioned && $request->query('size') === 'small' && str_ends_with($path, '.png')) {
            $path = rescue(fn () => $thumbnail->resolve($path), $path);
        }

        return Storage::disk('local')->response($path, headers: [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $versioned ? 'private, max-age=86400' : 'private, no-cache',
        ]);
    }
}

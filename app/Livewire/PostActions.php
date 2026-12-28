<?php

namespace App\Livewire;

use App\Actions\EvaluateBadgeConditions;
use App\Actions\Thread;
use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PostActions extends Component
{
    #[Locked]
    public int $postId;

    public function mount(int $postId): void
    {
        $this->postId = $postId;
    }

    public function toggleLike(Thread $threads, EvaluateBadgeConditions $badgeConditions): void
    {
        $user = Auth::user();
        abort_unless($user?->mayParticipate('like'), 403, 'Tu cuenta no dispone de este permiso de participación.');

        $receiverId = null;
        $threads->change(Post::visible()->findOrFail($this->postId), function (Post $locked) use ($user, &$receiverId): void {
            $receiverId = $locked->author_id;
            abort_if($locked->author_id === $user->id, 403, 'No puedes marcar tu propio contenido con Me gusta.');
            $keys = ['post_id' => $locked->id, 'user_id' => $user->id];
            if (DB::table('post_likes')->where($keys)->exists()) {
                DB::table('post_likes')->where($keys)->delete();

                return;
            }

            DB::table('post_likes')->insertOrIgnore($keys);
        });
        if ($receiverId !== null && ($receiver = User::find($receiverId)) !== null) {
            $badgeConditions->forUser($receiver, ['likes_received_count']);
        }
    }

    public function toggleBookmark(Thread $threads, EvaluateBadgeConditions $badgeConditions): void
    {
        $user = Auth::user();
        abort_unless($user?->mayParticipate('bookmark'), 403, 'Tu cuenta no dispone de este permiso de participación.');

        $receiverId = null;
        $threads->change(Post::visible()->findOrFail($this->postId), function (Post $locked) use ($user, &$receiverId): void {
            $receiverId = $locked->author_id;
            $this->toggleMembership('bookmarks', ['post_id' => $locked->id, 'user_id' => $user->id]);
        });
        if ($receiverId !== null && ($receiver = User::find($receiverId)) !== null) {
            $badgeConditions->forUser($receiver, ['bookmarks_received_count']);
        }
    }

    /** @param array<string, int> $keys */
    private function toggleMembership(string $table, array $keys): void
    {
        if (DB::table($table)->where($keys)->exists()) {
            DB::table($table)->where($keys)->delete();

            return;
        }

        DB::table($table)->insertOrIgnore($keys);
    }

    public function render(): View
    {
        $user = Auth::user();
        $post = Post::visible()->withCount('likes')
            ->when($user !== null, fn ($query) => $query->withExists([
                'likes as liked' => fn ($likes) => $likes->whereKey($user->id),
                'bookmarks as saved' => fn ($bookmarks) => $bookmarks->whereKey($user->id),
            ]))
            ->findOrFail($this->postId);
        $reported = $user !== null && DB::table('reports')
            ->where('reporter_id', $user->id)
            ->where('target_type', 'post')
            ->where('target_id', $post->id)
            ->where('status', 'pending')
            ->exists();

        return view('livewire.post-actions', [
            'post' => $post,
            'liked' => (bool) ($post->liked ?? false),
            'saved' => (bool) ($post->saved ?? false),
            'reported' => $reported,
            'canLike' => $user?->mayParticipate('like') ?? false,
            'canBookmark' => $user?->mayParticipate('bookmark') ?? false,
        ]);
    }
}

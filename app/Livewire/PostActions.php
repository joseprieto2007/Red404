<?php

namespace App\Livewire;

use App\Actions\Thread;
use App\Models\Post;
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

    public function toggleLike(Thread $threads): void
    {
        $user = Auth::user();
        abort_unless($user?->mayParticipate('like'), 403, 'Tu cuenta no dispone de este permiso de participación.');

        $threads->change(Post::visible()->findOrFail($this->postId), function (Post $locked) use ($user): void {
            abort_if($locked->author_id === $user->id, 403, 'No puedes marcar tu propio contenido con Me gusta.');
            $this->toggleMembership('post_likes', ['post_id' => $locked->id, 'user_id' => $user->id]);
        });
    }

    public function toggleBookmark(Thread $threads): void
    {
        $user = Auth::user();
        abort_unless($user?->mayParticipate('bookmark'), 403, 'Tu cuenta no dispone de este permiso de participación.');

        $threads->change(Post::visible()->findOrFail($this->postId), function (Post $locked) use ($user): void {
            $this->toggleMembership('bookmarks', ['post_id' => $locked->id, 'user_id' => $user->id]);
        });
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
        $post = Post::visible()->with(['author', 'category'])->withCount('likes')->findOrFail($this->postId);
        $user = Auth::user();

        return view('livewire.post-actions', [
            'post' => $post,
            'liked' => $user !== null && $post->likes()->whereKey($user->id)->exists(),
            'saved' => $user !== null && $post->bookmarks()->whereKey($user->id)->exists(),
            'canLike' => $user?->mayParticipate('like') ?? false,
            'canBookmark' => $user?->mayParticipate('bookmark') ?? false,
        ]);
    }
}

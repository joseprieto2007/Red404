<?php

namespace App\Livewire;

use App\Actions\ForumNotifications;
use App\Actions\Thread;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PostLike extends Component
{
    #[Locked]
    public int $postId;

    #[Locked]
    public bool $canLike = false;

    public int $count = 0;

    public bool $liked = false;

    public function mount(int $postId, int $count = 0, bool $liked = false, bool $canLike = false): void
    {
        $this->postId = $postId;
        $this->count = $count;
        $this->liked = $liked;
        $this->canLike = $canLike;
    }

    public function toggle(Thread $threads, ForumNotifications $notifications): void
    {
        $user = Auth::user();
        abort_unless($user?->mayParticipate('like'), 403, 'Tu cuenta no dispone de este permiso de participación.');

        $threads->change(Post::visible()->findOrFail($this->postId), function (Post $locked) use ($user, $notifications): void {
            abort_if($locked->author_id === $user->id, 403, 'No puedes marcar tu propio contenido con Me gusta.');
            $keys = ['post_id' => $locked->id, 'user_id' => $user->id];

            if (DB::table('post_likes')->where($keys)->exists()) {
                DB::table('post_likes')->where($keys)->delete();

                return;
            }

            DB::table('post_likes')->insertOrIgnore($keys);
            $notifications->send($locked->author, $user, 'like', $locked);
        });

        $this->count = DB::table('post_likes')->where('post_id', $this->postId)->count();
        $this->liked = DB::table('post_likes')
            ->where(['post_id' => $this->postId, 'user_id' => $user->id])
            ->exists();
    }

    public function render(): View
    {
        return view('livewire.post-like');
    }
}

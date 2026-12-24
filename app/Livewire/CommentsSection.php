<?php

namespace App\Livewire;

use App\Actions\ForumNotifications;
use App\Actions\Thread;
use App\Models\Post;
use App\Support\CommentText;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class CommentsSection extends Component
{
    use WithPagination;

    #[Locked]
    public int $postId;

    #[Locked]
    public ?int $answerId = null;

    #[Locked]
    public bool $nested = false;

    #[Locked]
    public string $sectionId = 'comentarios';

    public bool $composerOpen = false;

    public string $body = '';

    public function mount(int $postId, ?int $answerId = null, bool $nested = false, bool $startComposer = false, string $sectionId = 'comentarios'): void
    {
        $this->postId = $postId;
        $this->answerId = $answerId;
        $this->nested = $nested;
        $this->sectionId = $sectionId;
        $this->composerOpen = $startComposer || old('body') !== null;
    }

    public function publishComment(Thread $threads, ForumNotifications $notifications): void
    {
        $user = Auth::user();
        abort_unless($user?->mayParticipate('comment'), 403, 'Tu cuenta no dispone de este permiso de participación.');
        $post = Post::visible()->findOrFail($this->postId);
        Gate::forUser($user)->authorize('reply', $post);

        $this->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $body = $this->body;
        $answerId = $this->answerId;

        $threads->change($post, function (Post $locked) use ($answerId, $body, $notifications, $threads, $user): void {
            Gate::forUser($user)->authorize('reply', $locked);
            $target = $answerId === null ? null : $threads->answer($locked, $answerId);
            $comment = $locked->threadComments()->make(['body' => $body]);
            $comment->answer()->associate($target);
            $comment->author()->associate($user);
            $comment->save();

            $notifications->send(
                $target ? $target->author : $locked->author,
                $user,
                $target ? 'answer-comment' : 'comment',
                $locked,
                $target,
                $comment,
            );
        });

        $this->reset('body');
        $this->composerOpen = false;
        $this->resetPage('comentarios');
        $this->dispatch('comment-changed');
    }

    public function deleteComment(int $commentId, Thread $threads): void
    {
        $user = Auth::user();
        abort_unless($user?->isActive(), 403, 'Tu cuenta no puede participar en este momento.');

        $post = Post::visible()->findOrFail($this->postId);

        $threads->change($post, function (Post $locked) use ($commentId, $threads, $user): void {
            $comment = $threads->comment($locked, $commentId);
            Gate::forUser($user)->authorize('update', [$comment, $locked]);
            $comment->delete();
        });

        $this->resetPage('comentarios');
        $this->dispatch('comment-changed');
    }

    public function render(): View
    {
        $post = Post::visible()->with('author')->findOrFail($this->postId);
        $answer = $this->answerId === null
            ? null
            : $post->answers()->visible()->whereKey($this->answerId)->firstOrFail();
        $comments = ($answer === null ? $post->comments() : $answer->comments())
            ->visible()
            ->with('author')
            ->latest()
            ->orderByDesc('id')
            ->paginate(15, pageName: 'comentarios');

        $user = Auth::user();

        return view('livewire.comments-section', [
            'post' => $post,
            'answer' => $answer,
            'comments' => $comments,
            'canReply' => $user !== null && Gate::forUser($user)->allows('reply', $post),
            'commentText' => app(CommentText::class),
        ]);
    }
}

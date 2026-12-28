<?php

namespace App\Livewire;

use App\Actions\EvaluateBadgeConditions;
use App\Actions\ForumNotifications;
use App\Actions\Thread;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\CommentText;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    public ?int $replyingTo = null;

    public ?int $expandedRepliesFor = null;

    public function mount(int $postId, ?int $answerId = null, bool $nested = false, bool $startComposer = false, string $sectionId = 'comentarios'): void
    {
        $this->postId = $postId;
        $this->answerId = $answerId;
        $this->nested = $nested;
        $this->sectionId = $sectionId;
        $this->composerOpen = $startComposer || old('body') !== null;
    }

    public function startReply(int $commentId): void
    {
        $this->replyingTo = $commentId;
        $this->composerOpen = false;
        $this->reset('body');
        $this->resetValidation('body');
    }

    public function cancelReply(): void
    {
        $this->reset('replyingTo', 'body');
        $this->resetValidation('body');
    }

    public function toggleComposer(): void
    {
        $this->composerOpen = ! $this->composerOpen;
        if ($this->composerOpen) {
            $this->replyingTo = null;
            $this->reset('body');
            $this->resetValidation('body');
        }
    }

    public function publishComment(Thread $threads, ForumNotifications $notifications, EvaluateBadgeConditions $badgeConditions): void
    {
        $this->publish(null, $threads, $notifications, $badgeConditions);
    }

    public function publishReply(int $commentId, Thread $threads, ForumNotifications $notifications, EvaluateBadgeConditions $badgeConditions): void
    {
        $this->publish($commentId, $threads, $notifications, $badgeConditions);
    }

    private function publish(?int $replyToId, Thread $threads, ForumNotifications $notifications, EvaluateBadgeConditions $badgeConditions): void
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

        $threads->change($post, function (Post $locked) use ($replyToId, $answerId, $body, $notifications, $threads, $user): void {
            Gate::forUser($user)->authorize('reply', $locked);
            $target = $answerId === null ? null : $threads->answer($locked, $answerId);
            $replyTarget = $replyToId === null ? null : $threads->comment($locked, $replyToId);
            if ($replyTarget !== null) {
                $replyAnswerId = $replyTarget->answer_id === null ? null : (int) $replyTarget->answer_id;
                abort_unless($replyAnswerId === $answerId, 404);
            }
            $parent = $replyTarget === null ? null : ($replyTarget->parent_id === null
                ? $replyTarget
                : $threads->comment($locked, $replyTarget->parent_id));
            $comment = $locked->threadComments()->make(['body' => $body]);
            $comment->answer()->associate($target);
            $comment->parent()->associate($parent);
            if ($replyTarget !== null) {
                $comment->replyTo()->associate($replyTarget);
            }
            $comment->author()->associate($user);
            $comment->save();

            if ($replyTarget !== null) {
                $notifications->send($replyTarget->author, $user, 'comment-reply', $locked, $target, $comment);
            } else {
                $notifications->send(
                    $target ? $target->author : $locked->author,
                    $user,
                    $target ? 'answer-comment' : 'comment',
                    $locked,
                    $target,
                    $comment,
                );
            }
        });

        $this->reset('body');
        if ($replyToId !== null) {
            $this->expandedRepliesFor = $replyToId;
        }
        $this->reset('replyingTo');
        $this->composerOpen = false;
        $this->resetValidation('body');
        $this->resetPage('comentarios');
        $this->dispatch('comment-changed');
        $badgeConditions->forUser($user, $replyToId === null
            ? ['comments_count']
            : ['comments_count', 'replies_count']);
        $this->dispatch('toast', message: 'Se publicó el comentario.');
    }

    public function toggleAnswer(int $commentId, Thread $threads, ForumNotifications $notifications, EvaluateBadgeConditions $badgeConditions): void
    {
        $user = Auth::user();
        abort_unless($user?->isActive(), 403, 'Tu cuenta no puede participar en este momento.');
        $post = Post::visible()->findOrFail($this->postId);
        $marked = false;
        $solutionAuthorId = null;

        $threads->change($post, function (Post $locked) use ($commentId, $threads, $notifications, $user, &$marked, &$solutionAuthorId): void {
            $comment = $threads->comment($locked, $commentId);
            $solutionAuthorId = $comment->author_id;
            Gate::forUser($user)->authorize('markAnswer', [$comment, $locked]);
            $comment->is_answer = ! $comment->is_answer;
            $comment->save();
            $marked = $comment->is_answer;

            if ($comment->is_answer) {
                $notifications->send($comment->author, $user, 'comment-answer', $locked, comment: $comment);
            }
        });

        $users = User::query()->whereIn('id', array_filter([$solutionAuthorId, $post->author_id]))->get();
        foreach ($users as $candidate) {
            $conditionKeys = [];
            if ($candidate->id === $solutionAuthorId) {
                $conditionKeys[] = 'solutions_count';
            }
            if ($candidate->id === $post->author_id) {
                $conditionKeys[] = 'resolved_posts_count';
            }
            $badgeConditions->forUser($candidate, $conditionKeys);
        }
        $this->dispatch('comment-changed');
        $this->dispatch('toast', message: $marked
            ? 'El comentario se marcó como solución.'
            : 'Se retiró la solución del comentario.');
    }

    public function deleteComment(int $commentId, Thread $threads, EvaluateBadgeConditions $badgeConditions): void
    {
        $user = Auth::user();
        abort_unless($user?->isActive(), 403, 'Tu cuenta no puede participar en este momento.');

        $post = Post::visible()->findOrFail($this->postId);

        $threads->change($post, function (Post $locked) use ($commentId, $threads, $user): void {
            $comment = $threads->comment($locked, $commentId);
            $commentAnswerId = $comment->answer_id === null ? null : (int) $comment->answer_id;
            abort_unless($commentAnswerId === $this->answerId, 404);
            Gate::forUser($user)->authorize('update', [$comment, $locked]);
            $comment->delete();
        });

        if ($this->replyingTo === $commentId) {
            $this->reset('replyingTo', 'body');
        }
        $this->resetPage('comentarios');
        $this->dispatch('comment-changed');
        $badgeConditions->forUser($user, ['comments_count', 'replies_count']);
        $this->dispatch('toast', message: 'Se eliminó el comentario.');
    }

    public function render(): View
    {
        $post = Post::visible()->findOrFail($this->postId);
        $answer = $this->answerId === null
            ? null
            : $post->answers()->visible()->whereKey($this->answerId)->firstOrFail();
        $commentsQuery = ($answer === null ? $post->comments() : $answer->comments())->visible();
        $commentsCount = (clone $commentsQuery)->count();
        $comments = $commentsQuery
            ->whereNull('comments.parent_id')
            ->with([
                'author' => fn ($author) => $author->select(User::CARD_COLUMNS)->with('roles'),
                'replies' => fn ($replies) => $replies->visible()
                    ->with(['author' => fn ($author) => $author->select(User::CARD_COLUMNS)->with('roles')])
                    ->orderBy('id'),
            ])
            ->latest()
            ->orderByDesc('id')
            ->paginate(15, pageName: 'comentarios');

        $replyChildren = [];
        foreach ($comments as $comment) {
            $byId = $comment->replies->keyBy('id');
            foreach ($comment->replies as $reply) {
                $target = $reply->reply_to_id;
                $parentKey = $target !== null && $target !== $comment->id && $byId->has($target)
                    ? $target
                    : $comment->id;
                $replyChildren[$parentKey][] = $reply;
            }
        }

        $user = Auth::user();
        $commentIds = $comments->getCollection()
            ->flatMap(fn (Comment $comment): array => $comment->replies->pluck('id')->prepend($comment->id)->all())
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
        $reportedCommentIds = $user !== null && $commentIds !== []
            ? DB::table('reports')->where('reporter_id', $user->id)
                ->where('target_type', 'comment')->where('status', 'pending')->whereIn('target_id', $commentIds)
                ->pluck('target_id')->map(fn ($id) => (int) $id)->all()
            : [];

        return view('livewire.comments-section', [
            'post' => $post,
            'answer' => $answer,
            'comments' => $comments,
            'commentsCount' => $commentsCount,
            'replyChildren' => $replyChildren,
            'reportedCommentIds' => $reportedCommentIds,
            'canReply' => $user !== null && Gate::forUser($user)->allows('reply', $post),
            'verificationRequired' => $user !== null && ! $user->hasVerifiedEmail() && $post->isOpen(),
            'commentText' => app(CommentText::class),
        ]);
    }
}

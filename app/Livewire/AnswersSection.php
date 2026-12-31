<?php

namespace App\Livewire;

use App\Actions\EvaluateBadgeConditions;
use App\Actions\ForumNotifications;
use App\Actions\Thread;
use App\Models\Post;
use App\Models\User;
use App\Support\RichDocument;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class AnswersSection extends Component
{
    use WithPagination;

    #[Locked]
    public int $postId;

    #[Locked]
    public ?int $focusId = null;

    public bool $composerOpen = false;

    public string $document = '';

    /** @var array<int, bool> */
    public array $openComments = [];

    public ?int $composerAnswerId = null;

    public function mount(int $postId, ?int $focusId = null): void
    {
        $this->postId = $postId;
        $this->focusId = $focusId;
        $this->composerOpen = old('document') !== null;
    }

    public function publishAnswer(RichDocument $documents, ForumNotifications $notifications, Thread $threads, EvaluateBadgeConditions $badgeConditions): void
    {
        $user = Auth::user();
        abort_unless($user?->mayParticipate('answer'), 403, 'Tu cuenta no dispone de este permiso de participación.');
        $post = Post::visible()->findOrFail($this->postId);
        Gate::forUser($user)->authorize('answer', $post);

        $this->validate([
            'document' => ['required', 'string', 'max:1200000'],
        ]);

        $body = $documents->parse($this->document);

        $threads->change($post, function (Post $locked) use ($body, $documents, $notifications, $user): void {
            Gate::forUser($user)->authorize('answer', $locked);
            $answer = $locked->answers()->make(['document' => $body['document'], 'body_text' => $body['text']]);
            $answer->author()->associate($user);
            $answer->save();
            $documents->validateMedia($body['media'], $user, $answer, attach: true);
            $notifications->send($locked->author, $user, 'answer', $locked, $answer);
        });

        $this->reset('document');
        $this->composerOpen = false;
        $this->resetPage('respuestas');
        $this->dispatch('toast', message: 'Se publicó la respuesta.');
        $badgeConditions->forUser($user, ['answers_count']);
    }

    public function toggleAnswerLike(int $answerId, Thread $threads, ForumNotifications $notifications, EvaluateBadgeConditions $badgeConditions): void
    {
        $user = Auth::user();
        abort_unless($user?->mayParticipate('like'), 403, 'Tu cuenta no dispone de este permiso de participación.');

        $post = Post::visible()->findOrFail($this->postId);

        $receiverId = null;
        $threads->change($post, function (Post $locked) use ($answerId, $threads, $user, $notifications, &$receiverId): void {
            $answer = $threads->answer($locked, $answerId);
            $receiverId = $answer->author_id;
            abort_if($answer->author_id === $user->id, 403, 'No puedes marcar tu propio contenido con Me gusta.');
            $keys = ['answer_id' => $answer->id, 'user_id' => $user->id];
            if (DB::table('answer_likes')->where($keys)->exists()) {
                DB::table('answer_likes')->where($keys)->delete();

                return;
            }

            DB::table('answer_likes')->insertOrIgnore($keys);
            $notifications->send($answer->author, $user, 'answer-like', $locked, $answer);
        });
        if ($receiverId !== null && ($receiver = User::find($receiverId)) !== null) {
            $badgeConditions->forUser($receiver, ['likes_received_count']);
        }
    }

    public function toggleSolution(int $answerId, ForumNotifications $notifications, Thread $threads, EvaluateBadgeConditions $badgeConditions): void
    {
        $user = Auth::user();
        abort_unless($user?->isActive(), 403, 'Tu cuenta no puede participar en este momento.');

        $post = Post::visible()->findOrFail($this->postId);
        $removed = false;

        $threads->change($post, function (Post $locked) use ($answerId, $notifications, $threads, $user, &$removed): void {
            Gate::forUser($user)->authorize('solve', $locked);
            $answer = $threads->answer($locked, $answerId);
            $selection = DB::table('accepted_solutions');
            $current = $selection->where('post_id', $locked->id)->value('answer_id');

            if ((int) $current === $answer->id) {
                $selection->where('post_id', $locked->id)->delete();
                $removed = true;

                return;
            }

            DB::table('accepted_solutions')->updateOrInsert(['post_id' => $locked->id], ['answer_id' => $answer->id]);
            $notifications->send($answer->author, $user, 'accepted', $locked, $answer);
        });
        $users = User::query()->whereKey($post->author_id)->get();
        foreach ($users as $candidate) {
            $badgeConditions->forUser($candidate, ['resolved_posts_count']);
        }

        $this->dispatch('toast', message: $removed
            ? 'Se retiró la solución.'
            : 'La respuesta se marcó como solución.');
    }

    public function deleteAnswer(int $answerId, Thread $threads, EvaluateBadgeConditions $badgeConditions): void
    {
        $user = Auth::user();
        abort_unless($user?->isActive(), 403, 'Tu cuenta no puede participar en este momento.');

        $post = Post::visible()->findOrFail($this->postId);
        $answerAuthorId = null;

        $threads->change($post, function (Post $locked) use ($answerId, $threads, $user, &$answerAuthorId): void {
            $answer = $threads->answer($locked, $answerId);
            $answerAuthorId = $answer->author_id;
            Gate::forUser($user)->authorize('delete', [$answer, $locked]);
            DB::table('accepted_solutions')->where('post_id', $locked->id)->where('answer_id', $answer->id)->delete();
            $answer->delete();
        });

        $users = User::query()->whereIn('id', array_filter([$answerAuthorId, $post->author_id]))->get();
        foreach ($users as $candidate) {
            $conditionKeys = [];
            if ($candidate->id === $answerAuthorId) {
                $conditionKeys[] = 'answers_count';
            }
            if ($candidate->id === $post->author_id) {
                $conditionKeys[] = 'resolved_posts_count';
            }
            $badgeConditions->forUser($candidate, $conditionKeys);
        }
        $this->redirectRoute('posts.show', ['post' => $this->postId]);
        $this->dispatch('toast', message: 'Se eliminó la respuesta.');
    }

    public function toggleComments(int $answerId): void
    {
        $open = $this->openComments;

        if (isset($open[$answerId])) {
            unset($open[$answerId]);
            $this->openComments = $open;
            if ($this->composerAnswerId === $answerId) {
                $this->composerAnswerId = null;
            }

            return;
        }

        $open[$answerId] = true;
        $this->openComments = $open;

        $hasComments = Post::visible()->findOrFail($this->postId)
            ->answers()->visible()->whereKey($answerId)
            ->whereHas('visibleComments')
            ->exists();

        $this->composerAnswerId = $hasComments ? null : $answerId;
    }

    #[On('comment-changed')]
    public function refreshCommentCount(): void
    {
        $this->composerAnswerId = null;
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
        $post = Post::visible()->findOrFail($this->postId);
        $user = Auth::user();
        $accepted = DB::table('accepted_solutions')
            ->join('answers', 'answers.id', '=', 'accepted_solutions.answer_id')
            ->where('accepted_solutions.post_id', $post->id)
            ->whereNull('answers.hidden_at')
            ->whereNull('answers.deleted_at')
            ->value('accepted_solutions.answer_id');

        $query = $post->answers()->visible()
            ->with(['author' => fn ($author) => $author->select(User::CARD_COLUMNS)->with('roles')])
            ->withCount([
                'likes',
                'visibleComments as comments_count',
            ]);
        if ($user !== null) {
            $query->withExists(['likes as liked' => fn (Builder $likes) => $likes->whereKey($user->id)]);
        }
        if ($accepted !== null) {
            $query->orderByRaw('CASE WHEN answers.id = ? THEN 0 ELSE 1 END', [$accepted]);
        }

        $answers = $this->focusId !== null
            ? $query->whereKey($this->focusId)->get()
            : $query->oldest()->orderBy('id')->paginate(15, pageName: 'respuestas');

        $answerIds = $answers instanceof Collection ? $answers->modelKeys() : $answers->getCollection()->modelKeys();
        $reportedAnswerIds = $user !== null && $answerIds !== []
            ? DB::table('reports')->where('reporter_id', $user->id)
                ->where('target_type', 'answer')->where('status', 'pending')->whereIn('target_id', $answerIds)
                ->pluck('target_id')->map(fn ($id) => (int) $id)->all()
            : [];

        return view('livewire.answers-section', [
            'post' => $post,
            'answers' => $answers,
            'accepted' => $accepted !== null ? (int) $accepted : null,
            'focused' => $this->focusId !== null,
            'reportedAnswerIds' => $reportedAnswerIds,
            'canAnswer' => $user !== null && Gate::forUser($user)->allows('answer', $post),
            'verificationRequired' => $user !== null && ! $user->hasVerifiedEmail() && $post->isOpen(),
        ]);
    }
}

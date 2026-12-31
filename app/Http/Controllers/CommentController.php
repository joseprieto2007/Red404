<?php

namespace App\Http\Controllers;

use App\Actions\ForumNotifications;
use App\Actions\Thread;
use App\Http\Requests\SaveCommentRequest;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function __construct(private Thread $threads, private ForumNotifications $notifications) {}

    public function store(SaveCommentRequest $request, Post $post, ?int $answer = null): RedirectResponse
    {
        $actor = $request->user();
        $answerId = $answer === null ? null : $answer;
        $parentId = $request->filled('parent_id') ? $request->integer('parent_id') : null;

        $comment = $this->threads->change($post, function (Post $locked) use ($request, $answerId, $parentId, $actor): Comment {
            Gate::authorize('reply', $locked);
            $target = $answerId === null ? null : $this->threads->answer($locked, $answerId);
            $replyTarget = $parentId === null ? null : $this->threads->comment($locked, $parentId);
            if ($replyTarget !== null) {
                $replyAnswerId = $replyTarget->answer_id === null ? null : (int) $replyTarget->answer_id;
                abort_unless($replyAnswerId === $answerId, 404);
            }
            $parent = $replyTarget === null ? null : ($replyTarget->parent_id === null
                ? $replyTarget
                : $this->threads->comment($locked, $replyTarget->parent_id));
            $comment = $locked->threadComments()->make($request->safe()->only(['body']));
            $comment->answer()->associate($target);
            $comment->parent()->associate($parent);
            if ($replyTarget !== null) {
                $comment->replyTo()->associate($replyTarget);
            }
            $comment->author()->associate($actor);
            $comment->save();

            if ($replyTarget !== null) {
                $this->notifications->send($replyTarget->author, $actor, 'comment-reply', $locked, $target, $comment);
            } else {
                $this->notifications->send(
                    $target ? $target->author : $locked->author,
                    $actor,
                    $target ? 'answer-comment' : 'comment',
                    $locked,
                    $target,
                    $comment,
                );
            }

            return $comment;
        });

        return $this->destination($post, $comment, 'Se publicó el comentario.');
    }

    public function edit(Post $post, int $comment): View
    {
        $record = $this->threads->comment($post, $comment);
        Gate::authorize('update', [$record, $post]);

        return view('comments.edit', ['post' => $post, 'comment' => $record]);
    }

    public function update(SaveCommentRequest $request, Post $post, int $comment): RedirectResponse
    {
        $record = $this->threads->change($post, function (Post $locked) use ($request, $comment): Comment {
            $record = $this->threads->comment($locked, $comment);
            Gate::authorize('update', [$record, $locked]);
            $record->fill($request->safe()->only(['body']));
            if ($record->isDirty()) {
                $record->edited_at = now();
                $record->save();
            }

            return $record;
        });

        return $this->destination($post, $record, 'Se actualizó el comentario.');
    }

    public function destroy(Post $post, int $comment): RedirectResponse
    {
        $record = $this->threads->change($post, function (Post $locked) use ($comment): Comment {
            $record = $this->threads->comment($locked, $comment);
            Gate::authorize('update', [$record, $locked]);
            $record->delete();

            return $record;
        });

        return $this->destination($post, $record, 'Se eliminó el comentario.');
    }

    private function destination(Post $post, Comment $comment, string $status): RedirectResponse
    {
        $url = $comment->answer_id
            ? route('answers.show', [$post, $comment->answer_id])
            : route('posts.show', $post);

        return redirect()->to($url.'#comentarios')->with('status', $status);
    }
}

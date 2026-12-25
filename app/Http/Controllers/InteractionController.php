<?php

namespace App\Http\Controllers;

use App\Actions\ForumNotifications;
use App\Actions\Thread;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InteractionController extends Controller
{
    public function __construct(private Thread $threads, private ForumNotifications $notifications) {}

    public function solution(Request $request, Post $post): RedirectResponse
    {
        $accepting = $request->isMethod('PUT');
        if ($accepting) {
            $request->validate(['answer_id' => ['required', 'integer']]);
        }

        $this->threads->change($post, function (Post $locked) use ($request, $accepting): void {
            Gate::authorize('solve', $locked);
            $selection = DB::table('accepted_solutions');
            if (! $accepting) {
                $selection->where('post_id', $locked->id)->delete();

                return;
            }

            $answer = $this->threads->answer($locked, $request->integer('answer_id'));
            $current = $selection->where('post_id', $locked->id)->value('answer_id');
            if ((int) $current !== $answer->id) {
                DB::table('accepted_solutions')->updateOrInsert(['post_id' => $locked->id], ['answer_id' => $answer->id]);
                $this->notifications->send($answer->author, $request->user(), 'accepted', $locked, $answer);
            }
        });

        return back()->with('status', $accepting
            ? 'La respuesta se marcó como solución.'
            : 'Se retiró la solución.');
    }

    public function like(Request $request, Post $post, ?int $answer = null): RedirectResponse
    {
        $this->threads->change($post, function (Post $locked) use ($request, $answer): void {
            $user = $request->user();
            $target = $answer === null ? $locked : $this->threads->answer($locked, $answer);
            abort_if($target->author_id === $user->id, 403, 'No puedes marcar tu propio contenido con Me gusta.');
            $added = $this->setMembership(
                $request,
                $answer === null ? 'post_likes' : 'answer_likes',
                [$answer === null ? 'post_id' : 'answer_id' => $target->id, 'user_id' => $user->id],
            );
            if ($added) {
                $this->notifications->send(
                    $target->author,
                    $user,
                    $answer === null ? 'like' : 'answer-like',
                    $locked,
                    $answer === null ? null : $target,
                );
            }
        });

        return back();
    }

    public function bookmark(Request $request, Post $post): RedirectResponse
    {
        $this->threads->change($post, function (Post $locked) use ($request): void {
            $this->setMembership($request, 'bookmarks', ['post_id' => $locked->id, 'user_id' => $request->user()->id]);
        });

        return back();
    }

    /** @param array<string, int> $keys */
    private function setMembership(Request $request, string $table, array $keys): bool
    {
        if ($request->isMethod('PUT')) {
            return DB::table($table)->insertOrIgnore($keys) > 0;
        } else {
            DB::table($table)->where($keys)->delete();

            return false;
        }
    }
}

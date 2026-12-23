<?php

namespace App\Http\Controllers;

use App\Actions\ForumNotifications;
use App\Actions\Thread;
use App\Http\Requests\SaveAnswerRequest;
use App\Models\Answer;
use App\Models\Post;
use App\Support\RichDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AnswerController extends Controller
{
    public function __construct(private Thread $threads, private RichDocument $documents, private ForumNotifications $notifications) {}

    public function store(SaveAnswerRequest $request, Post $post): RedirectResponse
    {
        $body = $this->documents->parse($request->string('document')->toString());
        $author = $request->user();

        $answer = $this->threads->change($post, function (Post $locked) use ($body, $author): Answer {
            Gate::authorize('reply', $locked);
            abort_unless($locked->type === Post::QUESTION, 403, 'Los aportes solo admiten comentarios.');
            $answer = $locked->answers()->make(['document' => $body['document'], 'body_text' => $body['text']]);
            $answer->author()->associate($author);
            $answer->save();
            $this->documents->validateMedia($body['media'], $author, $answer, attach: true);
            $this->notifications->send($locked->author, $author, 'answer', $locked, $answer);

            return $answer;
        });

        return redirect()->route('answers.show', [$post, $answer])->with('status', 'Se publicó tu respuesta.');
    }

    public function edit(Post $post, int $answer): View
    {
        $record = $this->threads->answer($post, $answer);
        Gate::authorize('update', [$record, $post]);

        return view('answers.edit', ['post' => $post, 'answer' => $record]);
    }

    public function update(SaveAnswerRequest $request, Post $post, int $answer): RedirectResponse
    {
        $body = $this->documents->parse($request->string('document')->toString());
        $this->threads->change($post, function (Post $locked) use ($request, $answer, $body): void {
            $record = $this->threads->answer($locked, $answer);
            Gate::authorize('update', [$record, $locked]);
            $record->fill(['document' => $body['document'], 'body_text' => $body['text']]);
            if ($record->isDirty()) {
                $record->edited_at = now();
                $record->save();
            }
            $this->documents->validateMedia($body['media'], $request->user(), $record, attach: true);
        });

        return redirect()->route('answers.show', [$post, $answer])->with('status', 'Se actualizó tu respuesta.');
    }

    public function destroy(Post $post, int $answer): RedirectResponse
    {
        $this->threads->change($post, function (Post $locked) use ($answer): void {
            $record = $this->threads->answer($locked, $answer);
            Gate::authorize('delete', [$record, $locked]);
            DB::table('accepted_solutions')->where('post_id', $locked->id)->where('answer_id', $record->id)->delete();
            $record->delete();
        });

        return redirect()->route('posts.show', $post)->with('status', 'Se retiró tu respuesta.');
    }
}

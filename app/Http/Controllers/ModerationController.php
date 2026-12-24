<?php

namespace App\Http\Controllers;

use App\Actions\ClassifyPost;
use App\Actions\ModerateContent;
use App\Actions\ModerationLog;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Support\CommentText;
use App\Support\RichDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModerationController extends Controller
{
    public function reports(Request $request, ModerateContent $content): View
    {
        $input = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', Rule::in(array_keys(ReportController::STATUSES))]]);
        $status = $input['status'] ?? 'pending';
        $query = $content->reportsFor($request->user())->leftJoin('users as reporters', 'reporters.id', '=', 'reports.reporter_id')
            ->leftJoin('users as reviewers', 'reviewers.id', '=', 'reports.reviewer_id')
            ->select('reports.*', 'reporters.username as reporter', 'reviewers.username as reviewer')->where('reports.status', $status);

        if (isset($input['q'])) {
            $term = '%'.$input['q'].'%';
            $query->where(fn ($match) => $match
                ->whereLike('reports.reason', $term)->orWhereLike('reports.detail', $term)
                ->orWhereLike('reports.resolution', $term)->orWhereLike('reporters.username', $term)
                ->when(ctype_digit($input['q']), fn ($byId) => $byId->orWhere('reports.target_id', $input['q'])));
        }

        return view('admin.reports', [
            'reports' => $query->orderByDesc('reports.id')->paginate(15)->withQueryString(),
            'status' => $status,
            'statuses' => ReportController::STATUSES,
            'reasons' => ReportController::REASONS,
            'kinds' => ModerationLog::TARGETS,
        ]);
    }

    public function posts(Request $request): View
    {
        $input = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'visibility' => ['nullable', Rule::in(['visible', 'hidden', 'deleted'])],
        ]);
        $posts = Post::withTrashed()->with([
            'author' => fn ($author) => $author->select(User::CARD_COLUMNS),
            'category' => fn ($category) => $category->select(['id', 'name']),
        ]);
        if (isset($input['q'])) {
            $term = '%'.$input['q'].'%';
            $posts->where(fn (Builder $query) => $query->whereLike('title', $term)->orWhereLike('body_text', $term));
        }
        match ($input['visibility'] ?? null) {
            'visible' => $posts->withoutTrashed()->whereNull('hidden_at'),
            'hidden' => $posts->withoutTrashed()->whereNotNull('hidden_at'),
            'deleted' => $posts->onlyTrashed(),
            default => $posts,
        };

        return view('admin.posts', ['posts' => $posts->latest()->orderByDesc('id')->paginate(20)->withQueryString()]);
    }

    public function target(string $kind, int $target, ModerateContent $content, RichDocument $documents, CommentText $commentText): View
    {
        $item = $content->target($kind, $target, includeUnavailable: true);
        $post = $item instanceof Post ? $item : Post::withTrashed()->findOrFail($item->post_id);
        $post->load(['category', 'tags']);

        return view('admin.target', [
            'kind' => $kind,
            'kindLabel' => ModerationLog::TARGETS[$kind],
            'item' => $item,
            'post' => $post,
            'body' => $item instanceof Comment ? $commentText->render($item->body) : $documents->render($item->document, staff: true),
            'categories' => Category::where('is_active', true)->orWhere('id', $post->category_id)->orderBy('name')->get(),
            'tags' => Tag::where('is_active', true)->orWhereIn('id', $post->tags->modelKeys())->orderBy('name')->get(),
            'actions' => ModerationLog::ACTIONS,
        ]);
    }

    public function change(Request $request, string $kind, int $target, ModerateContent $content): RedirectResponse
    {
        $input = $request->validate([
            'action' => ['required', Rule::in(['hide', 'restore', 'remove', 'close', 'reopen'])],
            'reason' => ['required', 'string', 'max:1500'],
        ]);
        $content->change($request->user(), $kind, $target, $input['action'], $input['reason']);

        return back()->with('status', 'Se aplicó y registró la acción de moderación.');
    }

    public function classification(Request $request, int $post, ClassifyPost $classification): RedirectResponse
    {
        $input = $request->validate([
            'category_id' => ['required', 'integer'],
            'tags' => ['required', 'array', 'list', 'min:1', 'max:5'],
            'tags.*' => ['required', 'integer', 'distinct'],
            'reason' => ['required', 'string', 'max:1500'],
        ]);
        $classification->apply($request->user(), $post, $request->integer('category_id'), $input['tags'], $input['reason']);

        return back()->with('status', 'Se actualizó la clasificación.');
    }

    public function history(Request $request): View
    {
        $input = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $query = DB::table('moderation_actions as actions')->leftJoin('users as actors', 'actors.id', '=', 'actions.actor_id')
            ->select('actions.*', 'actors.username as actor');
        if (isset($input['q'])) {
            $term = '%'.$input['q'].'%';
            $query->where(fn ($match) => $match->whereLike('actions.reason', $term)
                ->orWhereLike('actions.action', $term)->orWhereLike('actors.username', $term)
                ->when(ctype_digit($input['q']), fn ($byId) => $byId->orWhere('actions.target_id', $input['q'])));
        }

        return view('admin.history', [
            'events' => $query->orderByDesc('actions.id')->paginate(25)->withQueryString(),
            'actions' => ModerationLog::ACTIONS,
            'kinds' => ModerationLog::TARGETS,
        ]);
    }
}

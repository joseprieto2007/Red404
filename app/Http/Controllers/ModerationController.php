<?php

namespace App\Http\Controllers;

use App\Actions\ClassifyPost;
use App\Actions\ModerateContent;
use App\Actions\ModerationLog;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\CommentText;
use App\Support\RichDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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

    public function bulkReports(Request $request, ModerationLog $log, ModerateContent $content): RedirectResponse
    {
        $input = $request->validate([
            'selected' => ['required', 'array', 'list', 'min:1'],
            'selected.*' => ['required', 'integer', 'distinct'],
            'action' => ['required', Rule::in(['resolved', 'dismissed'])],
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $actor = $request->user();
        $reports = $content->reportsFor($actor)
            ->whereIn('reports.id', $input['selected'])
            ->where('reports.status', 'pending')
            ->pluck('reports.id');

        DB::transaction(function () use ($reports, $input, $actor, $log): void {
            foreach ($reports as $report) {
                DB::table('reports')->where('id', $report)->where('status', 'pending')->update([
                    'status' => $input['action'],
                    'pending_slot' => null,
                    'reviewer_id' => $actor->id,
                    'resolution' => $input['reason'],
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ]);
                $log->record($actor, 'report', (int) $report, $input['action'], $input['reason']);
            }
        }, 3);

        return back()->with('status', $reports->count().' reportes actualizados.');
    }

    public function report(Request $request, int $report, ModerateContent $content, RichDocument $documents, CommentText $commentText): View
    {
        $record = $content->reportsFor($request->user())
            ->leftJoin('users as reporters', 'reporters.id', '=', 'reports.reporter_id')
            ->leftJoin('users as reviewers', 'reviewers.id', '=', 'reports.reviewer_id')
            ->select('reports.*', 'reporters.username as reporter', 'reviewers.username as reviewer')
            ->where('reports.id', $report)
            ->firstOrFail();
        $item = $content->target($record->target_type, $record->target_id, includeUnavailable: true);
        $post = $item instanceof Post ? $item : Post::withTrashed()->findOrFail($item->post_id);
        $post->load(['author', 'category', 'tags']);

        return view('admin.report', [
            'report' => $record,
            'kind' => $record->target_type,
            'kindLabel' => ModerationLog::TARGETS[$record->target_type],
            'item' => $item,
            'post' => $post,
            'body' => $item instanceof Comment ? $commentText->render($item->body) : $documents->render($item->document, staff: true),
            'reasons' => ReportController::REASONS,
            'statuses' => ReportController::STATUSES,
        ]);
    }

    public function posts(Request $request): View
    {
        $input = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'visibility' => ['nullable', Rule::in(['visible', 'hidden', 'deleted'])],
        ]);
        $posts = Post::withTrashed()->select([
            'id', 'title', 'type', 'author_id', 'category_id', 'closed_at', 'hidden_at', 'deleted_at',
        ])->with([
            'author' => fn ($author) => $author->select(User::CARD_COLUMNS)->with('roles'),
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

    public function bulkPosts(Request $request, ModerateContent $content, ModerationLog $log): RedirectResponse
    {
        $input = $request->validate([
            'selected' => ['required', 'array', 'list', 'min:1'],
            'selected.*' => ['required', 'integer', 'distinct'],
            'action' => ['required', Rule::in(['hide', 'restore', 'remove', 'delete', 'close', 'reopen'])],
            'reason' => ['required', 'string', 'max:1500'],
        ]);

        foreach ($input['selected'] as $postId) {
            if ($input['action'] === 'delete') {
                Gate::forUser($request->user())->authorize('administer', User::class);
                Post::withTrashed()->whereKey($postId)->firstOrFail()->forceDelete();
                $log->record($request->user(), 'post', $postId, 'delete', $input['reason']);

                continue;
            }
            $content->change($request->user(), 'post', $postId, $input['action'], $input['reason']);
        }

        return back()->with('status', count($input['selected']).' publicaciones actualizadas.');
    }

    public function destroyPost(Request $request, int $post, ModerationLog $log): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('administer', User::class);
        $input = $request->validate(['reason' => ['required', 'string', 'max:1500']]);
        Post::withTrashed()->findOrFail($post)->forceDelete();
        $log->record($request->user(), 'post', $post, 'delete', $input['reason']);

        return redirect()->route('admin.posts')->with('status', 'La publicación fue eliminada definitivamente.');
    }

    public function pinPost(Request $request, int $post): RedirectResponse
    {
        $input = $request->validate([
            'duration' => ['required', Rule::in(['24', '72', '168', '720', 'custom'])],
            'custom_duration' => ['nullable', 'integer', 'min:1', 'max:8760', Rule::requiredIf($request->input('duration') === 'custom')],
        ]);
        $duration = $input['duration'] === 'custom' ? (int) $input['custom_duration'] : (int) $input['duration'];
        $record = Post::visible()->findOrFail($post);
        $record->forceFill([
            'pinned_until' => now()->addHours($duration),
            'pin_duration_hours' => $duration,
        ])->save();

        return back()->with('status', 'La publicación quedó fijada durante '.$duration.' horas.');
    }

    public function unpinPost(int $post): RedirectResponse
    {
        $record = Post::visible()->findOrFail($post);
        $record->forceFill(['pinned_until' => null, 'pin_duration_hours' => null])->save();

        return back()->with('status', 'La publicación dejó de estar fijada.');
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
            'tag_names' => ['required', 'array', 'list', 'min:1', 'max:5'],
            'tag_names.*' => ['required', 'string', 'distinct', 'max:80'],
            'reason' => ['required', 'string', 'max:1500'],
        ]);
        $tagIds = $classification->tagsForPublication($input['tag_names']);
        $classification->apply($request->user(), $post, $request->integer('category_id'), $tagIds, $input['reason']);

        return back()->with('status', 'Se actualizó la clasificación.');
    }

    public function history(Request $request): View
    {
        $request->session()->put('admin.history_seen_at.'.$request->user()->id, now()->toDateTimeString());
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

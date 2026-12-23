<?php

namespace App\Actions;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ModerateContent
{
    public const TYPES = ['post', 'answer', 'comment'];

    public function __construct(private ModerationLog $log, private ForumNotifications $notifications) {}

    public function target(string $type, int $id, bool $includeUnavailable = false): Post|Answer|Comment
    {
        return match ($type) {
            'post' => ($includeUnavailable ? Post::withTrashed() : Post::visible())->findOrFail($id),
            'answer' => ($includeUnavailable ? Answer::withTrashed() : Answer::visible())->findOrFail($id),
            'comment' => ($includeUnavailable ? Comment::withTrashed() : Comment::visible())->findOrFail($id),
            default => abort(404),
        };
    }

    public function reportsFor(User $reviewer): Builder
    {
        $reports = DB::table('reports');

        foreach (['post' => 'posts', 'answer' => 'answers', 'comment' => 'comments'] as $kind => $table) {
            $reports->whereNotExists(DB::table($table)->selectRaw('1')->where('reports.target_type', $kind)
                ->whereColumn($table.'.id', 'reports.target_id')->where($table.'.author_id', $reviewer->id));
        }

        return $reports;
    }

    public function change(User $actor, string $type, int $id, string $action, string $reason): void
    {
        Gate::forUser($actor)->authorize('moderate', User::class);
        $original = $this->target($type, $id, includeUnavailable: true);
        $postId = $original instanceof Post ? $original->id : $original->post_id;
        abort_if($type !== 'post' && in_array($action, ['close', 'reopen'], true), 422);

        DB::transaction(function () use ($actor, $type, $id, $action, $reason, $postId): void {
            $post = Post::withTrashed()->lockForUpdate()->findOrFail($postId);
            $target = $type === 'post' ? $post : $this->target($type, $id, includeUnavailable: true);
            match ($action) {
                'hide' => $target->forceFill(['hidden_at' => now()])->save(),
                'remove' => $target->delete(),
                'restore' => $target->forceFill(['hidden_at' => null, 'deleted_at' => null])->save(),
                'close', 'reopen' => $post->forceFill(['closed_at' => $action === 'close' ? now() : null])->save(),
                default => abort(422),
            };

            if (in_array($action, ['hide', 'remove'], true)) {
                if ($target instanceof Answer) {
                    DB::table('accepted_solutions')->where('post_id', $postId)->where('answer_id', $id)->delete();
                }
                $this->notifications->send($target->author, $actor, 'removal', reason: $reason);
            }

            $this->log->record($actor, $type, $id, $action, $reason);
        }, 3);
    }
}

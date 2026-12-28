<?php

namespace App\Actions;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

class ForumNotifications
{
    public const LABELS = [
        'answer' => 'Tu pregunta recibió una respuesta.',
        'comment' => 'Tu publicación recibió un comentario.',
        'answer-comment' => 'Tu respuesta recibió un comentario.',
        'comment-reply' => 'Alguien respondió a tu comentario.',
        'comment-answer' => 'Tu comentario fue marcado como respuesta.',
        'accepted' => 'Tu respuesta fue marcada como solución.',
        'answer-like' => 'A alguien le gustó tu respuesta.',
        'removal' => 'Un miembro del equipo retiró contenido que publicaste.',
        'suspension' => 'Tu participación ha sido suspendida temporalmente.',
        'restoration' => 'El equipo restableció el acceso a tu cuenta.',
        'disabled' => 'El equipo deshabilitó tu cuenta.',
        'followed-post' => 'Alguien a quien sigues publicó algo nuevo.',
        'badge-level' => 'Has alcanzado un nuevo nivel de insignia.',
    ];

    public function send(
        ?User $recipient,
        User $actor,
        string $type,
        ?Post $post = null,
        ?Answer $answer = null,
        ?Comment $comment = null,
        ?string $reason = null,
    ): void {
        if ($recipient === null || $recipient->is($actor)) {
            return;
        }

        $recipient->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => $type,
            'data' => array_filter([
                'actor_id' => $actor->id,
                'post_id' => $post?->id,
                'answer_id' => $answer?->id,
                'comment_id' => $comment?->id,
                'reason' => $reason,
                'post_title' => $post?->title,
                'post_author_username' => $type === 'followed-post' ? $actor->username : null,
            ], fn (mixed $value): bool => $value !== null),
        ]);
    }

    public function sendToFollowers(User $actor, Post $post): void
    {
        $data = json_encode([
            'actor_id' => $actor->id,
            'post_id' => $post->id,
            'post_title' => $post->title,
            'post_author_username' => $actor->username,
        ], JSON_THROW_ON_ERROR);

        $actor->followers()->wherePivot('notifications_enabled', true)
            ->whereKeyNot($actor->id)->select('users.id')
            ->chunkById(100, function ($followers) use ($data): void {
                $now = now();
                DatabaseNotification::query()->insert($followers->map(fn (User $follower): array => [
                    'id' => Str::uuid()->toString(),
                    'notifiable_type' => $follower->getMorphClass(),
                    'notifiable_id' => $follower->id,
                    'type' => 'followed-post',
                    'data' => $data,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            }, 'users.id', 'id');
    }

    /** @return Builder<DatabaseNotification> */
    public function visible(User $user): Builder
    {
        return $user->notifications()->getQuery()->whereNotIn('type', ['like', 'badge-level'])->where(function (Builder $notifications): void {
            $notifications->whereNull('data->post_id')
                ->orWhere(function (Builder $activity): void {
                    $activity->whereExists(Post::visible()->whereColumn('posts.id', 'notifications.data->post_id')->selectRaw('1'))
                        ->where(fn (Builder $answer) => $answer->whereNull('data->answer_id')
                            ->orWhereExists(Answer::visible()->whereColumn('answers.id', 'notifications.data->answer_id')->selectRaw('1')))
                        ->where(fn (Builder $comment) => $comment->whereNull('data->comment_id')
                            ->orWhereExists(Comment::visible()->whereColumn('comments.id', 'notifications.data->comment_id')->selectRaw('1')));
                });
        });
    }

    public function readForPost(User $user, Post $post): void
    {
        $this->visible($user)
            ->where('data->post_id', $post->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}

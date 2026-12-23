<?php

namespace App\Policies;

use App\Models\Answer;
use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;

class AnswerPolicy
{
    public function update(User $user, Answer $answer, Post $post): Response
    {
        if (! $post->isVisible() || $answer->post_id !== $post->id || $answer->hidden_at !== null || $answer->trashed()) {
            return Response::denyAsNotFound();
        }

        return $user->mayParticipate('answer') && $post->isOpen() && $answer->author_id === $user->id
            ? Response::allow()
            : Response::deny('Solo puedes editar tus respuestas en preguntas abiertas.');
    }

    public function delete(User $user, Answer $answer, Post $post): Response
    {
        $authorization = $this->update($user, $answer, $post);
        if ($authorization->denied()) {
            return $authorization;
        }

        return $answer->comments()->withTrashed()->where(fn (Builder $comment) => $comment
            ->whereNull('author_id')->orWhere('author_id', '!=', $user->id))->exists()
            ? Response::deny('Para retirar una respuesta con comentarios de otras personas, envía un reporte.')
            : Response::allow();
    }
}

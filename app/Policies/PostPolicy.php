<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;

class PostPolicy
{
    public function reply(User $user, Post $post): Response
    {
        if (! $post->isVisible()) {
            return Response::denyAsNotFound();
        }

        return $user->mayParticipate('comment') && $post->isOpen()
            ? Response::allow()
            : Response::deny('La publicación no admite nuevas respuestas ni comentarios.');
    }

    public function answer(User $user, Post $post): Response
    {
        if (! $post->isVisible()) {
            return Response::denyAsNotFound();
        }

        return $user->mayParticipate('answer') && $post->isOpen() && $post->type === Post::QUESTION
            ? Response::allow()
            : Response::deny('Esta publicación no admite respuestas de tu cuenta.');
    }

    public function solve(User $user, Post $post): Response
    {
        if (! $post->isVisible()) {
            return Response::denyAsNotFound();
        }

        return $user->mayParticipate('solution') && $post->isOpen() && $post->type === Post::QUESTION && $post->author_id === $user->id
            ? Response::allow()
            : Response::deny('Solo quien publicó la pregunta abierta puede elegir una solución.');
    }

    public function update(User $user, Post $post): Response
    {
        if ($post->trashed()) {
            return Response::denyAsNotFound();
        }

        return $user->mayParticipate('publish') && $post->author_id === $user->id
            && ($post->published_at === null || $post->isOpen())
            ? Response::allow()
            : Response::deny('Solo puedes editar tus publicaciones abiertas.');
    }

    public function delete(User $user, Post $post): Response
    {
        $authorization = $this->update($user, $post);
        if ($authorization->denied()) {
            return $authorization;
        }

        $others = fn (Builder $reply) => $reply->whereNull('author_id')->orWhere('author_id', '!=', $user->id);

        return $post->answers()->withTrashed()->where($others)->exists()
            || $post->threadComments()->withTrashed()->where($others)->exists()
            ? Response::deny('Para retirar una publicación con participación de otras personas, envía un reporte.')
            : Response::allow();
    }
}

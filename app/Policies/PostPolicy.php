<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Access\Response;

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
        if ($post->trashed()) {
            return Response::denyAsNotFound();
        }

        if ($user->isAdministrator()) {
            return Response::allow();
        }

        if (! $user->mayParticipate('publish') || $post->author_id !== $user->id) {
            return Response::deny('Solo puedes eliminar tus propias publicaciones.');
        }

        return Response::allow();
    }

    public function toggleParticipation(User $user, Post $post): Response
    {
        if ($post->trashed()) {
            return Response::denyAsNotFound();
        }

        return $user->isAdministrator() || $post->author_id === $user->id
            ? Response::allow()
            : Response::deny('Solo quien creó la publicación o un administrador puede cambiar su participación.');
    }
}

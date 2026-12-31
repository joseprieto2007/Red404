<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CommentPolicy
{
    public function markAnswer(User $user, Comment $comment, Post $post): Response
    {
        if (! $post->isVisible() || $comment->post_id !== $post->id || $comment->hidden_at !== null || $comment->trashed()) {
            return Response::denyAsNotFound();
        }

        $owner = $post->type === Post::QUESTION
            && $post->author_id === $user->id
            && $post->isOpen()
            && $user->mayParticipate('solution');
        $admin = $post->type === Post::QUESTION
            && $user->isActive()
            && $user->isAdministrator();

        return $owner || $admin
            ? Response::allow()
            : Response::deny('Solo quien publicó el hilo o un administrador puede marcar respuestas.');
    }

    public function update(User $user, Comment $comment, Post $post): Response
    {
        if (! $post->isVisible() || $comment->post_id !== $post->id || $comment->hidden_at !== null || $comment->trashed()) {
            return Response::denyAsNotFound();
        }

        return $user->mayParticipate('comment') && $post->isOpen() && $comment->author_id === $user->id
            ? Response::allow()
            : Response::deny('Solo puedes modificar tus comentarios en hilos abiertos.');
    }
}

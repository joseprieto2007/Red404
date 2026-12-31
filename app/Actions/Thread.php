<?php

namespace App\Actions;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Post;
use Closure;
use Illuminate\Support\Facades\DB;

class Thread
{
    /**
     * @template TResult
     *
     * @param  Closure(Post): TResult  $change
     * @return TResult
     */
    public function change(Post $post, Closure $change): mixed
    {
        return DB::transaction(fn () => $change(Post::visible()->lockForUpdate()->findOrFail($post->id)), 3);
    }

    public function answer(Post $post, int $id): Answer
    {
        return $post->answers()->visible()->whereKey($id)->firstOrFail();
    }

    public function comment(Post $post, int $id): Comment
    {
        return $post->threadComments()->visible()->whereKey($id)->firstOrFail();
    }
}

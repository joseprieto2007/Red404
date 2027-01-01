<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\RichDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class DiagnoseController extends Controller
{
    public function __invoke(string $secret): JsonResponse
    {
        abort_unless(hash_equals((string) config('services.cron.secret'), $secret), 404);

        try {
            $repaired = [];
            Post::withTrashed()
                ->where(fn ($query) => $query->whereNull('slug')->orWhere('slug', ''))
                ->each(function (Post $post) use (&$repaired): void {
                    $post->slug = Post::uniqueSlug((string) $post->title, $post->id);
                    $post->saveQuietly();
                    $repaired[] = ['id' => $post->id, 'slug' => $post->slug];
                });

            $home = app(PostController::class)->index()->render();
            $post = Post::query()->first();
            $show = null;

            if ($post) {
                $showResponse = app(PostController::class)->show($post, app(RichDocument::class));
                $show = $showResponse instanceof View
                    ? ['ok' => true, 'length' => strlen($showResponse->render()->getContent())]
                    : ['redirect' => $showResponse->getTargetUrl()];
            }

            return response()->json([
                'ok' => true,
                'repaired' => $repaired,
                'posts' => Post::withTrashed()->get(['id', 'slug', 'title', 'deleted_at']),
                'columns' => Schema::getColumnListing('posts'),
                'home_length' => strlen($home->getContent()),
                'show' => $show,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'posts' => Post::withTrashed()->get(['id', 'slug', 'title', 'deleted_at']),
                'columns' => Schema::getColumnListing('posts'),
                'trace' => collect($e->getTrace())->take(12)->map(fn (array $frame): string => ($frame['file'] ?? '[internal]').':'.($frame['line'] ?? '?').' '.($frame['class'] ?? '').($frame['type'] ?? '').($frame['function'] ?? ''))->all(),
            ], 500);
        }
    }
}

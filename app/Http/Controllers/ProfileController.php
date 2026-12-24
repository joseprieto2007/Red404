<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function __invoke(Request $request, User $user): View
    {
        $tab = $request->query('tab');
        $tab = in_array($tab, ['posts', 'answers', 'solutions', 'saved'], true) ? $tab : 'posts';

        return $this->showProfile($request, $user, $tab);
    }

    public function saved(Request $request): View
    {
        return $this->showProfile($request, $request->user(), 'saved');
    }

    private function showProfile(Request $request, User $user, string $tab): View
    {
        $isOwnProfile = $request->user()?->is($user) ?? false;
        abort_if($tab === 'saved' && ! $isOwnProfile, 404);

        $posts = Post::visible()->whereBelongsTo($user, 'author');
        $answers = Answer::visible()->whereBelongsTo($user, 'author');
        $solutions = (clone $answers)->whereExists(function ($query): void {
            $query->selectRaw('1')->from('accepted_solutions')->whereColumn('accepted_solutions.answer_id', 'answers.id');
        });
        $counts = ['posts' => $posts->count(), 'answers' => $answers->count(), 'solutions' => $solutions->count()];
        if ($tab === 'posts' || $tab === 'saved') {
            $postList = $tab === 'saved'
                ? Post::visible()->whereHas('bookmarks', fn (Builder $users) => $users->whereKey($user->id))
                : $posts;
            $items = $postList->with(['author', 'category', 'tags'])->withExists('acceptedAnswers')->withCount([
                'likes', 'answers' => fn (Builder $query) => $query->whereNull('answers.hidden_at'),
                'comments' => fn (Builder $query) => $query->whereNull('comments.hidden_at'),
            ]);
            if ($viewerId = $request->user()?->id) {
                $items->withExists(['likes as liked' => fn (Builder $query) => $query->whereKey($viewerId)]);
            }
            $items = $items->latest()->orderByDesc('id')->paginate($tab === 'saved' ? 20 : 15)->withQueryString();
        } else {
            $items = ($tab === 'solutions' ? $solutions : $answers)->with('post')->latest()->orderByDesc('id')->paginate(15)->withQueryString();
        }

        return view('users.show', [
            'user' => $user,
            'tab' => $tab,
            'counts' => $counts,
            'items' => $items,
            'isOwnProfile' => $isOwnProfile,
        ]);
    }

    public function avatar(User $user): StreamedResponse
    {
        abort_unless($user->avatar_path && Storage::disk('local')->exists($user->avatar_path), 404);

        return Storage::disk('local')->response($user->avatar_path, headers: ['X-Content-Type-Options' => 'nosniff']);
    }
}

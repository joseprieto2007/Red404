<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\MediaUpload;
use App\Models\Post;
use App\Support\RichDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->mayParticipate('publish') || $user->mayParticipate('answer'), 403);
        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000']]);
        $path = $request->file('image')?->store('forum-media', 'local');
        abort_unless(is_string($path), 503, 'No se pudo guardar la imagen.');

        try {
            $media = MediaUpload::create(['user_id' => $user->id, 'path' => $path]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return response()->json(['src' => route('media.show', $media, false)], 201);
    }

    public function show(Request $request, MediaUpload $media): StreamedResponse
    {
        $visible = match (true) {
            $media->post_id !== null => Post::visible()->whereKey($media->post_id)->exists(),
            $media->answer_id !== null => Answer::visible()->whereKey($media->answer_id)->exists(),
            default => $request->user() !== null && $media->user_id === $request->user()->id,
        };

        abort_unless($visible, 404);

        return $this->stream($media);
    }

    public function staff(MediaUpload $media): StreamedResponse
    {
        abort_if($media->post_id === null && $media->answer_id === null, 404);

        return $this->stream($media);
    }

    private function stream(MediaUpload $media): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($media->path), 404);

        return Storage::disk('local')->response($media->path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function preview(Request $request, RichDocument $documents): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->mayParticipate('publish') || $user->mayParticipate('answer'), 403);
        $input = $request->validate([
            'document' => ['required', 'string', 'max:1200000'],
            'post_id' => ['nullable', 'integer'],
            'answer_id' => ['nullable', 'integer'],
        ]);
        $post = isset($input['post_id']) ? Post::visible()->whereKey($request->integer('post_id'))->firstOrFail() : null;
        $answer = isset($input['answer_id']) ? Answer::visible()->with('post')->whereKey($request->integer('answer_id'))->firstOrFail() : null;
        if ($answer) {
            Gate::authorize('update', [$answer, $answer->post]);
        } elseif ($post) {
            Gate::authorize('update', $post);
        }
        $body = $documents->parse($input['document'], publishing: false);
        $documents->validateMedia($body['media'], $user, $answer ?? $post);

        return response()->json(['html' => $documents->render($body['document'])->toHtml()]);
    }
}

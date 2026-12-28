<?php

use App\Models\MediaUpload;
use App\Models\Post;
use App\Models\User;
use App\Support\RichDocument;
use Database\Seeders\ForumCatalogSeeder;
use Database\Seeders\SystemAnnouncementSeeder;
use Illuminate\Support\Facades\Storage;

test('the system announcement seeds a pinned post showing the post badges', function () {
    Storage::fake('local');
    $this->seed(ForumCatalogSeeder::class);

    $this->seed(SystemAnnouncementSeeder::class);

    $post = Post::where('title', 'Insignias de publicaciones: cómo desbloquearlas')->sole();
    expect($post->author->username)->toBe(User::SYSTEM_USERNAME)
        ->and($post->pinned_until?->isFuture())->toBeTrue()
        ->and($post->pin_duration_hours)->toBe(8760);

    $media = MediaUpload::where('post_id', $post->id)->get();
    expect($media)->toHaveCount(3);
    $media->each(fn (MediaUpload $upload): mixed => expect(Storage::disk('local')->exists($upload->path))->toBeTrue());

    $parsed = app(RichDocument::class)->parse(json_encode($post->document, JSON_THROW_ON_ERROR));
    expect($parsed['media'])->toHaveCount(3);

    $this->seed(SystemAnnouncementSeeder::class);

    expect(Post::where('title', 'Insignias de publicaciones: cómo desbloquearlas')->count())->toBe(1)
        ->and(MediaUpload::where('post_id', $post->id)->count())->toBe(3);
});

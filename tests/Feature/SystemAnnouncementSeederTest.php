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

test('the system account keeps a yellow post line and images beside the text', function () {
    Storage::fake('local');
    $this->seed(ForumCatalogSeeder::class);
    $this->seed(SystemAnnouncementSeeder::class);

    $system = User::where('username', User::SYSTEM_USERNAME)->sole();
    $role = $system->roleModel();

    expect($system->role)->toBe('system')
        ->and($system->hasRole('system'))->toBeTrue()
        ->and($role?->label)->toBe('Sistema')
        ->and($role?->post_color_enabled)->toBeTrue()
        ->and($role?->postColor())->toBe('#E5A322');

    $post = Post::where('title', 'Insignias de publicaciones: cómo desbloquearlas')->sole();
    $images = array_values(array_filter($post->document['content'], fn (array $node): bool => $node['type'] === 'image'));
    $attributes = array_column($images, 'attrs');

    expect($attributes)->toHaveCount(3)
        ->and(array_column($attributes, 'scale'))->toBe([15, 15, 15])
        ->and(array_column($attributes, 'float'))->toBe(['left', 'right', 'left'])
        ->and(array_column($attributes, 'pixelated'))->toBe([true, true, true])
        ->and(array_column($attributes, 'width'))->toBe([24, 24, 24])
        ->and(array_column($attributes, 'height'))->toBe([24, 24, 24]);

    $html = app(RichDocument::class)->render($post->document)->toHtml();
    expect($html)->toContain('class="img-left img-pixelated" style="width: 15%; max-width: 100%;" width="24" height="24"')
        ->toContain('class="img-right img-pixelated" style="width: 15%; max-width: 100%;" width="24" height="24"')
        ->toContain('<h3>La chispa inicial</h3>')
        ->toContain('<h3>Cómo funciona</h3>')
        ->toContain('<blockquote><p>');
});

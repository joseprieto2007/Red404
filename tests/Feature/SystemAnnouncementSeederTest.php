<?php

use App\Models\MediaUpload;
use App\Models\Post;
use App\Models\User;
use App\Support\RichDocument;
use Database\Seeders\BadgeCatalogSeeder;
use Database\Seeders\ForumCatalogSeeder;
use Database\Seeders\SystemAnnouncementSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(ForumCatalogSeeder::class);
    $this->seed(BadgeCatalogSeeder::class);
});

test('the complete Red404 guide is seeded as one pinned system post', function () {
    $this->seed(SystemAnnouncementSeeder::class);

    $post = Post::where('title', 'Red404: qué es, por qué existe y cómo usarla')->sole();

    expect($post->author->username)->toBe(User::SYSTEM_USERNAME)
        ->and($post->pinned_until?->isFuture())->toBeTrue()
        ->and($post->pin_duration_hours)->toBe(8760)
        ->and($post->tags()->pluck('tags.name')->sort()->values()->all())
        ->toBe(['Bienvenida', 'Comunidad', 'Guia', 'Insignias', 'Red404']);

    $media = MediaUpload::where('post_id', $post->id)->get();
    expect($media)->toHaveCount(8)
        ->and($media->filter(fn (MediaUpload $item): bool => str_ends_with($item->path, '.svg')))->toHaveCount(0)
        ->and($media->filter(fn (MediaUpload $item): bool => str_ends_with($item->path, '.webp')))->toHaveCount(8);

    $parsed = app(RichDocument::class)->parse(json_encode($post->document, JSON_THROW_ON_ERROR));
    expect($parsed['media'])->toHaveCount(8)
        ->and($parsed['text'])->toContain('Qué es Red404')
        ->and($parsed['text'])->toContain('Por qué se creó')
        ->and($parsed['text'])->toContain('Cómo publicar una pregunta o un aporte')
        ->and($parsed['text'])->toContain('Cómo funcionan las insignias')
        ->and($parsed['text'])->toContain('1. Explora el inicio')
        ->and($parsed['text'])->toContain('6. Reporta con contexto')
        ->and($parsed['text'])->toContain('La chispa inicial')
        ->and($parsed['text'])->toContain('Referente por soluciones')
        ->and($parsed['text'])->toContain('Usuario Precursor');

    $html = app(RichDocument::class)->render($post->document)->toHtml();
    expect(substr_count($html, '<img'))->toBe(8);
});

test('the complete guide keeps the badge requirement tables', function () {
    $this->seed(SystemAnnouncementSeeder::class);

    $post = Post::where('title', 'Red404: qué es, por qué existe y cómo usarla')->sole();
    $tables = array_values(array_filter($post->document['content'], fn (array $node): bool => $node['type'] === 'table'));

    expect($tables)->toHaveCount(3)
        ->and(array_map(fn (array $table): mixed => $table['attrs']['variant'] ?? null, $tables))
        ->toBe(['badge-catalog', 'badge-catalog', 'badge-catalog']);

    $tableRows = array_map(
        fn (array $table): array => array_map(
            fn (array $row): array => array_map(
                fn (array $cell): string => implode('', array_map(
                    fn (array $block): string => $block['type'] === 'paragraph' ? $block['content'][0]['text'] : '',
                    $cell['content'],
                )),
                $row['content'],
            ),
            $table['content'],
        ),
        $tables,
    );

    expect($tableRows)->toBe([
        [
            ['Publicaciones'],
            ['Insignia', 'Nombre oficial', 'Cómo se consigue', 'Requisito'],
            ['', 'La chispa inicial', 'Abre conversaciones con preguntas y aportes útiles.', '10 publicaciones'],
            ['', 'Tejedor de ideas', 'Conecta dudas, experiencias y respuestas.', '50 publicaciones'],
            ['', 'Faro de la comunidad', 'Comparte conocimiento con constancia y orienta a quienes llegan.', '100 publicaciones'],
        ],
        [
            ['Soluciones'],
            ['Insignia', 'Nombre oficial', 'Cómo se consigue', 'Requisito'],
            ['', 'Primeras soluciones', 'Celebra tus primeras respuestas que resuelven una pregunta.', '5 soluciones aceptadas'],
            ['', 'Soluciones útiles', 'Ayuda de forma constante a resolver preguntas de la comunidad.', '15 soluciones aceptadas'],
            ['', 'Referente por soluciones', 'Tus soluciones frecuentes se convierten en una guía para otras personas.', '30 soluciones aceptadas'],
        ],
        [
            ['Reconocimientos especiales'],
            ['Insignia', 'Nombre oficial', 'Cómo se consigue', 'Requisito'],
            ['', 'Usuario Precursor', 'Reconoce a quienes estuvieron presentes en los primeros pasos del foro.', 'Primeros miembros en unirse a Red404'],
            ['', 'Equipo Oficial', 'Distingue a quienes administran, moderan y cuidan la comunidad.', 'Integrante del equipo de administración y moderación'],
        ],
    ]);

    $badgeImages = MediaUpload::where('post_id', $post->id)->where('path', 'like', '%.webp')->get();
    expect($badgeImages)->toHaveCount(8)
        ->and($badgeImages->every(fn (MediaUpload $image): bool => str_ends_with($image->path, '.webp')))->toBeTrue();

    $html = app(RichDocument::class)->render($post->document)->toHtml();
    expect(substr_count($html, '<table class="badge-catalog-table">'))->toBe(3)
        ->and($html)->toContain('class="img-left img-pixelated" width="48" height="48"');
});

test('the seeder removes the previous separate guides and remains idempotent', function () {
    $this->seed(SystemAnnouncementSeeder::class);

    $guide = Post::where('title', 'Red404: qué es, por qué existe y cómo usarla')->sole();
    $staleMedia = MediaUpload::create([
        'user_id' => $guide->author_id,
        'path' => 'forum-media/stale.png',
    ]);
    $staleMedia->forceFill(['post_id' => $guide->id])->save();

    $this->seed(SystemAnnouncementSeeder::class);

    expect(Post::where('title', '¡Bienvenido a Red404! Así funciona el foro')->count())->toBe(0)
        ->and(Post::where('title', 'Guía rápida de Red404')->count())->toBe(0)
        ->and(Post::where('title', 'Insignias de Red404: participa y reconoce')->count())->toBe(0)
        ->and(Post::where('title', 'Red404: qué es, por qué existe y cómo usarla')->count())->toBe(1)
        ->and(MediaUpload::where('post_id', $guide->id)->count())->toBe(8)
        ->and($staleMedia->fresh()->post_id)->toBeNull();
});

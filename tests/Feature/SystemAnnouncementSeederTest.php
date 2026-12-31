<?php

use App\Models\MediaUpload;
use App\Models\Post;
use App\Models\User;
use App\Support\RichDocument;
use Database\Seeders\BadgeCatalogSeeder;
use Database\Seeders\ForumCatalogSeeder;
use Database\Seeders\SystemAnnouncementSeeder;
use Illuminate\Support\Facades\Storage;

test('the welcome announcement is seeded as a compact system guide', function () {
    Storage::fake('local');
    $this->seed(ForumCatalogSeeder::class);
    $this->seed(BadgeCatalogSeeder::class);

    $this->seed(SystemAnnouncementSeeder::class);

    $post = Post::where('title', 'Guía rápida de Red404')->sole();

    expect($post->author->username)->toBe(User::SYSTEM_USERNAME)
        ->and($post->pinned_until?->isFuture())->toBeTrue()
        ->and($post->pin_duration_hours)->toBe(8760)
        ->and($post->tags()->pluck('tags.name')->sort()->values()->all())->toBe(['Bienvenida', 'Foro', 'Guia']);

    $welcomeMedia = MediaUpload::where('post_id', $post->id)->get();
    expect($welcomeMedia)->toHaveCount(8)
        ->and($welcomeMedia->every(fn (MediaUpload $image): bool => str_ends_with($image->path, '.svg')))->toBeTrue();

    $welcomeMedia->each(fn (MediaUpload $image) => expect(Storage::disk('local')->exists($image->path))->toBeTrue());

    $parsed = app(RichDocument::class)->parse(json_encode($post->document, JSON_THROW_ON_ERROR));
    expect($parsed['media'])->toHaveCount(8)
        ->and($parsed['text'])->toContain('1. Explora el inicio')
        ->and($parsed['text'])->toContain('2. Crea una publicación')
        ->and($parsed['text'])->toContain('3. Escribe con el editor')
        ->and($parsed['text'])->toContain('4. Lee, comenta y marca soluciones')
        ->and($parsed['text'])->toContain('5. Tu perfil y tu cuenta')
        ->and($parsed['text'])->toContain('6. Reporta con contexto')
        ->and($parsed['text'])->not->toContain('Cómo navegar por Red404')
        ->and($parsed['text'])->not->toContain('el logo aparece centrado debajo, en la bienvenida')
        ->and($parsed['text'])->not->toContain('Moderación')
        ->and($parsed['text'])->not->toContain('si puedes moderar')
        ->and($parsed['text'])->not->toContain('barra superior')
        ->and($parsed['text'])->not->toContain('filtros activos aparecen como etiquetas')
        ->and($parsed['text'])->not->toContain('si eres autor o moderador');

    $html = app(RichDocument::class)->render($post->document)->toHtml();
    expect(substr_count($html, '<img'))->toBe(8);
});

test('the badges announcement presents independent category tables of badge requirements', function () {
    Storage::fake('local');
    $this->seed(ForumCatalogSeeder::class);
    $this->seed(BadgeCatalogSeeder::class);

    $this->seed(SystemAnnouncementSeeder::class);

    $post = Post::where('title', 'Insignias de Red404: participa y reconoce')->sole();
    $tables = array_values(array_filter($post->document['content'], fn (array $node): bool => $node['type'] === 'table'));
    expect($tables)->toHaveCount(3)
        ->and(array_map(fn (array $table): mixed => $table['attrs']['variant'] ?? null, $tables))->toBe(['badge-catalog', 'badge-catalog', 'badge-catalog']);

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

    expect($post->author->username)->toBe(User::SYSTEM_USERNAME)
        ->and($tableRows)->toBe([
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
        ])
        ->and(MediaUpload::where('post_id', $post->id)->count())->toBe(8)
        ->and($post->tags()->pluck('tags.name')->sort()->values()->all())->toBe(['Comunidad', 'Insignias', 'Progreso']);

    $groupRows = array_map(fn (array $table): array => $table['content'][0]['content'][0], $tables);
    $badgeRows = [];
    foreach ($tables as $table) {
        $badgeRows = [...$badgeRows, ...array_slice($table['content'], 2)];
    }

    expect($groupRows)->toHaveCount(3)
        ->and(array_map(fn (array $cell): mixed => $cell['attrs']['colspan'] ?? null, $groupRows))->toBe([4, 4, 4])
        ->and(array_map(fn (array $cell): string => $cell['type'], $groupRows))->toBe(['tableHeader', 'tableHeader', 'tableHeader'])
        ->and($badgeRows)->toHaveCount(8);

    foreach ($badgeRows as $row) {
        expect($row['content'])->toHaveCount(4)
            ->and($row['content'][0]['content'])->toHaveCount(1)
            ->and($row['content'][0]['content'][0]['type'])->toBe('image');
    }

    $badgeImages = MediaUpload::where('post_id', $post->id)->get();
    $badgeImages->each(fn (MediaUpload $image) => expect(Storage::disk('local')->exists($image->path))->toBeTrue());
    expect($badgeImages->every(fn (MediaUpload $image): bool => str_ends_with($image->path, '.webp')))->toBeTrue();

    $parsed = app(RichDocument::class)->parse(json_encode($post->document, JSON_THROW_ON_ERROR));
    expect($parsed['media'])->toHaveCount(8)
        ->and($parsed['text'])->toContain('Primeras soluciones')
        ->and($parsed['text'])->toContain('Soluciones útiles')
        ->and($parsed['text'])->toContain('Referente por soluciones')
        ->and($parsed['text'])->toContain('Usuario Precursor')
        ->and($parsed['text'])->toContain('Equipo Oficial')
        ->and($parsed['text'])->toContain('Reconocimientos especiales')
        ->and($parsed['text'])->not->toContain('Recorrido / Etapa');

    $html = app(RichDocument::class)->render($post->document)->toHtml();
    expect(substr_count($html, '<img'))->toBe(8)
        ->and(substr_count($html, '<table class="badge-catalog-table">'))->toBe(3)
        ->and(substr_count($html, '<th><p>Insignia</p></th>'))->toBe(3)
        ->and(substr_count($html, '<th><p>Nombre oficial</p></th>'))->toBe(3)
        ->and(substr_count($html, '<th><p>Cómo se consigue</p></th>'))->toBe(3)
        ->and(substr_count($html, '<th><p>Requisito</p></th>'))->toBe(3)
        ->and($html)->toContain('<th colspan="4" style="text-align: center"><p>Publicaciones</p></th>')
        ->and($html)->toContain('<th colspan="4" style="text-align: center"><p>Soluciones</p></th>')
        ->and($html)->toContain('<th colspan="4" style="text-align: center"><p>Reconocimientos especiales</p></th>')
        ->and($html)->not->toContain('Recorrido / Etapa')
        ->and($html)->toContain('class="img-left img-pixelated" width="48" height="48"');
});

test('the seeder removes old system announcements and remains idempotent', function () {
    Storage::fake('local');
    $this->seed(ForumCatalogSeeder::class);
    $this->seed(BadgeCatalogSeeder::class);

    $this->seed(SystemAnnouncementSeeder::class);
    $welcomePost = Post::where('title', 'Guía rápida de Red404')->sole();
    $staleMedia = MediaUpload::create([
        'user_id' => $welcomePost->author_id,
        'path' => 'forum-media/stale.png',
    ]);
    $staleMedia->forceFill(['post_id' => $welcomePost->id])->save();

    $this->seed(SystemAnnouncementSeeder::class);

    expect(Post::where('title', '¡Bienvenido a Red404! Así funciona el foro')->count())->toBe(0)
        ->and(Post::where('title', 'Insignias de publicaciones: cómo desbloquearlas')->count())->toBe(0)
        ->and(Post::where('title', 'Guía rápida de Red404')->count())->toBe(1)
        ->and(Post::where('title', 'Insignias de Red404: participa y reconoce')->count())->toBe(1)
        ->and(MediaUpload::where('post_id', $welcomePost->id)->count())->toBe(8)
        ->and($staleMedia->fresh()->post_id)->toBeNull();
});

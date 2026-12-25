<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Comment;
use App\Models\MediaUpload;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ForumContentSeeder extends Seeder
{
    private const SAMPLE_POST_COUNT = 50;

    /** @var list<array{title: string, body: string, type: string}> */
    private const TOPICS = [
        [
            'title' => 'Cómo estructurar una API REST con Laravel',
            'body' => 'Estoy organizando una API para un proyecto nuevo y quiero separar correctamente controladores, recursos y validaciones. ¿Qué estructura os ha funcionado mejor?',
            'type' => Post::QUESTION,
        ],
        [
            'title' => 'Comparativa entre React y Vue para un panel interno',
            'body' => 'Necesito elegir una librería para un panel de administración pequeño. Me interesa especialmente la facilidad de mantenimiento y la accesibilidad.',
            'type' => Post::QUESTION,
        ],
        [
            'title' => 'Consejos para optimizar consultas SQL lentas',
            'body' => 'Una consulta con varios filtros y relaciones ha empezado a tardar demasiado. Comparto el caso para recoger ideas sobre índices, explain y carga de relaciones.',
            'type' => Post::QUESTION,
        ],
        [
            'title' => 'Mi flujo de trabajo con Docker y Git',
            'body' => 'Después de probar varias alternativas, este es el flujo que uso para levantar el entorno local, revisar cambios y evitar diferencias entre máquinas.',
            'type' => Post::CONTRIBUTION,
        ],
        [
            'title' => 'Validación de formularios en aplicaciones modernas',
            'body' => 'La validación en el cliente mejora la experiencia, pero nunca debe sustituir la del servidor. ¿Cómo coordináis ambos niveles sin duplicar demasiada lógica?',
            'type' => Post::QUESTION,
        ],
        [
            'title' => 'Qué aprendí migrando un proyecto a TypeScript',
            'body' => 'La migración gradual me permitió detectar errores antes de producción. Estos son algunos patrones que me ayudaron a mantener el cambio bajo control.',
            'type' => Post::CONTRIBUTION,
        ],
        [
            'title' => 'Buenas prácticas para proteger sesiones de usuario',
            'body' => 'Estoy revisando cookies, expiración y regeneración de sesiones en una aplicación web. ¿Qué comprobaciones de seguridad consideráis imprescindibles?',
            'type' => Post::QUESTION,
        ],
        [
            'title' => 'Introducción práctica a los workers de colas',
            'body' => 'Las tareas pesadas ya no bloquean las peticiones gracias a una cola. Comparto una introducción con ejemplos de reintentos, tiempos de espera y monitorización.',
            'type' => Post::CONTRIBUTION,
        ],
        [
            'title' => 'Cómo elegir entre almacenamiento local y S3',
            'body' => 'El proyecto empieza a recibir archivos de usuarios y quiero decidir cuándo tiene sentido moverlos a almacenamiento de objetos.',
            'type' => Post::QUESTION,
        ],
        [
            'title' => 'Pequeñas mejoras de accesibilidad que sí se notan',
            'body' => 'He recopilado cambios sencillos: foco visible, nombres accesibles, jerarquía de encabezados y navegación por teclado. Son pequeños, pero mejoran mucho la experiencia.',
            'type' => Post::CONTRIBUTION,
        ],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $this->clearForumContent();
        $this->call(ForumCatalogSeeder::class);

        $authors = User::factory()->count(self::SAMPLE_POST_COUNT)->create();
        $authors->each(function (User $author, int $index): void {
            if ($index >= (self::SAMPLE_POST_COUNT * .7)) {
                return;
            }

            $path = 'avatars/demo-'.$author->id.'.svg';
            Storage::disk('local')->put($path, $this->avatar($author, $index));
            $author->forceFill(['avatar_path' => $path])->save();
        });
        $categories = Category::query()
            ->whereIn('slug', [
                'programacion-general', 'desarrollo-web', 'desarrollo-movil', 'bases-de-datos',
                'algoritmos', 'seguridad', 'herramientas-de-desarrollo', 'otra',
            ])
            ->orderBy('id')
            ->get();
        $tags = Tag::query()->get();

        abort_unless($categories->count() === 8, 500, 'ForumContentSeeder requiere las categorías del foro.');

        for ($index = 0; $index < self::SAMPLE_POST_COUNT; $index++) {
            $topic = self::TOPICS[$index % count(self::TOPICS)];
            $author = $authors->get($index);
            $category = $categories->get($index % $categories->count());
            $type = $index % 4 === 0 ? Post::CONTRIBUTION : $topic['type'];
            $number = $index + 1;
            $body = $this->body($topic['body'], $index);
            $publishedAt = now()->subDays($index * 2)->subHours($index);
            $post = Post::factory()->for($author, 'author')->for($category)->create([
                'type' => $type,
                'title' => $topic['title'].' · Caso '.$number,
                'document' => $this->document($body),
                'body_text' => $body,
                'published_at' => $publishedAt,
                'created_at' => $publishedAt,
                'updated_at' => $publishedAt,
            ]);

            $post->tags()->sync($tags->random(min(2 + ($index % 2), $tags->count()))->modelKeys());
            $post->likes()->sync($authors->except([$index])->random(min(3, $authors->count() - 1))->modelKeys());

            $commentCount = 1 + ($index % 4);
            for ($commentIndex = 0; $commentIndex < $commentCount; $commentIndex++) {
                $commenter = $authors->get(($index + $commentIndex + 1) % $authors->count());
                Comment::factory()->for($post)->for($commenter, 'author')->create([
                    'body' => 'Comentario de la comunidad sobre el caso '.$number.'. Propongo revisar esta alternativa y compartir resultados.',
                    'is_answer' => $type === Post::QUESTION && $index % 3 === 0 && $commentIndex === 0,
                ]);
            }

            if ($index % 5 === 0) {
                $this->attachSampleImage($post, $author, $index);
            }
        }
    }

    private function clearForumContent(): void
    {
        MediaUpload::query()->get()->each(function (MediaUpload $media): void {
            Storage::disk('local')->delete($media->path);
            $media->delete();
        });

        DB::table('reports')->whereIn('target_type', ['post', 'answer', 'comment'])->delete();

        Post::withTrashed()->get()->each(function (Post $post): void {
            $post->forceDelete();
        });

        Category::query()->whereNotIn('slug', [
            'programacion-general', 'desarrollo-web', 'desarrollo-movil', 'bases-de-datos',
            'algoritmos', 'seguridad', 'herramientas-de-desarrollo', 'otra',
        ])->delete();
    }

    /** @return array<string, mixed> */
    private function document(string $body, ?string $imageSource = null): array
    {
        $content = array_map(fn (string $paragraph): array => [
            'type' => 'paragraph',
            'attrs' => ['textAlign' => 'center'],
            'content' => [['type' => 'text', 'text' => $paragraph]],
        ], explode("\n\n", $body));

        if ($imageSource !== null) {
            $content[] = [
                'type' => 'image',
                'attrs' => ['src' => $imageSource, 'alt' => 'Imagen de ejemplo de la publicación'],
            ];
        }

        return ['type' => 'doc', 'content' => $content];
    }

    private function attachSampleImage(Post $post, User $author, int $index): void
    {
        $id = (string) Str::uuid();
        $path = 'forum-media/sample-'.$id.'.svg';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 630"><rect width="1200" height="630" fill="#172033"/><circle cx="'.(180 + ($index * 80)).'" cy="180" r="140" fill="#2dd4bf" opacity=".8"/><circle cx="930" cy="440" r="220" fill="#f97316" opacity=".75"/><text x="80" y="530" fill="#fff" font-size="54" font-family="sans-serif">Red404 · Comunidad</text></svg>';

        Storage::disk('local')->put($path, $svg);
        $media = new MediaUpload(['user_id' => $author->id, 'path' => $path]);
        $media->forceFill(['id' => $id, 'post_id' => $post->id])->save();
        $post->update(['document' => $this->document($post->body_text, '/media/'.$id)]);
    }

    private function body(string $opening, int $index): string
    {
        $paragraphs = 1 + intdiv($index, 10);
        $sections = [$opening.' Caso práctico número '.($index + 1).' para comparar enfoques y compartir aprendizajes con la comunidad.'];

        for ($section = 1; $section < $paragraphs; $section++) {
            $sections[] = 'La solución debe considerar mantenimiento, accesibilidad, rendimiento y claridad. Esta sección amplía el contexto con detalles suficientes para que otras personas puedan reproducir la prueba y aportar una alternativa útil.';
        }

        return implode("\n\n", $sections);
    }

    private function avatar(User $user, int $index): string
    {
        $hue = ($index * 47) % 360;
        $initials = e($user->initials());

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 160">'
            .'<rect width="160" height="160" rx="80" fill="hsl('.$hue.' 55% 42%)"/>'
            .'<circle cx="80" cy="65" r="30" fill="#fff" opacity=".9"/>'
            .'<path d="M30 145c8-34 28-50 50-50s42 16 50 50" fill="#fff" opacity=".9"/>'
            .'<text x="80" y="24" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="18">'.$initials.'</text>'
            .'</svg>';
    }
}

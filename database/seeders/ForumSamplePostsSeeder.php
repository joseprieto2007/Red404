<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MediaUpload;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ForumSamplePostsSeeder extends Seeder
{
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

        $this->call(ForumCatalogSeeder::class);

        $authors = User::query()->whereIn('username', ['404', 'demo', 'test'])->get()->keyBy('username');
        abort_unless($authors->count() === 3, 500, 'ForumSamplePostsSeeder requiere los usuarios 404, demo y test.');

        $categories = Category::query()->get();
        $tags = Tag::query()->get();

        foreach (self::TOPICS as $index => $topic) {
            $author = $authors->values()->get($index % $authors->count());
            $category = $categories->get($index % $categories->count());
            $post = Post::factory()->for($author, 'author')->for($category)->create([
                'type' => $topic['type'],
                'title' => $topic['title'],
                'document' => $this->document($topic['body']),
                'body_text' => $topic['body'],
            ]);

            $post->tags()->sync($tags->random(min(2, $tags->count()))->modelKeys());

            if ($index % 3 === 0) {
                $this->attachSampleImage($post, $author, $index);
            }
        }
    }

    /** @return array<string, mixed> */
    private function document(string $body, ?string $imageSource = null): array
    {
        $content = [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $body]]]];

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
}

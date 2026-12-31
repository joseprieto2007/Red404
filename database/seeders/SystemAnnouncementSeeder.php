<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\Category;
use App\Models\MediaUpload;
use App\Models\Post;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use App\Support\RichDocument;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

class SystemAnnouncementSeeder extends Seeder
{
    private const WELCOME_TITLE = 'Guía rápida de Red404';

    private const BADGES_TITLE = 'Insignias de Red404: participa y reconoce';

    private const PIN_HOURS = 8760;

    private const ROLE_NAME = 'system';

    private const SYSTEM_COLOR = '#E5A322';

    private const WELCOME_IMAGES = [
        'home' => ['file' => 'inicio-del-foro.svg', 'alt' => 'Inicio real de Red404 con la bienvenida, filtros de tipo y categorías a la izquierda, buscador y publicaciones en el centro, y explorar publicaciones a la derecha', 'width' => 1280, 'height' => 840],
        'editor' => ['file' => 'editor-nueva-publicacion.svg', 'alt' => 'Formulario real de Nueva publicación con título, tipo, categoría, participación, editor, etiquetas y acciones', 'width' => 1040, 'height' => 560],
        'content' => ['file' => 'editor-contenido.svg', 'alt' => 'Editor enriquecido real con los grupos de herramientas y un ejemplo de contenido', 'width' => 1000, 'height' => 500],
        'comments' => ['file' => 'comentarios-y-acciones.svg', 'alt' => 'Publicación real con migas de pan, cabecera, etiquetas, acciones y comentarios con respuestas anidadas', 'width' => 1040, 'height' => 778],
        'profile' => ['file' => 'perfil-publico.svg', 'alt' => 'Perfil público real con foto, insignia de Usuario Precursor, biografía, enlaces, pestañas y botones de cuenta', 'width' => 1040, 'height' => 588],
        'appearance' => ['file' => 'apariencia.svg', 'alt' => 'Mi cuenta real con el menú de secciones y la selección de tema Claro, Oscuro o Automático', 'width' => 1040, 'height' => 568],
        'liked' => ['file' => 'actividad-me-gusta.svg', 'alt' => 'Mi cuenta en la actividad Me gusta con la lista de publicaciones que te gustan', 'width' => 1040, 'height' => 548],
        'report' => ['file' => 'reporte.svg', 'alt' => 'Formulario real para reportar una publicación con motivo, detalle opcional y acciones', 'width' => 1040, 'height' => 580],
    ];

    private const BADGE_ROWS = [
        ['slug' => 'la-chispa-inicial', 'category' => 'Publicaciones', 'requirement' => '10 publicaciones', 'description' => 'Abre conversaciones con preguntas y aportes útiles.'],
        ['slug' => 'tejedor-de-ideas', 'category' => 'Publicaciones', 'requirement' => '50 publicaciones', 'description' => 'Conecta dudas, experiencias y respuestas.'],
        ['slug' => 'faro-de-la-comunidad', 'category' => 'Publicaciones', 'requirement' => '100 publicaciones', 'description' => 'Comparte conocimiento con constancia y orienta a quienes llegan.'],
        ['slug' => 'primeras-soluciones', 'category' => 'Soluciones', 'requirement' => '5 soluciones aceptadas', 'description' => 'Celebra tus primeras respuestas que resuelven una pregunta.'],
        ['slug' => 'soluciones-utiles', 'category' => 'Soluciones', 'requirement' => '15 soluciones aceptadas', 'description' => 'Ayuda de forma constante a resolver preguntas de la comunidad.'],
        ['slug' => 'referente-por-soluciones', 'category' => 'Soluciones', 'requirement' => '30 soluciones aceptadas', 'description' => 'Tus soluciones frecuentes se convierten en una guía para otras personas.'],
        ['slug' => 'usuario-precursor', 'category' => 'Reconocimientos especiales', 'requirement' => 'Primeros miembros en unirse a Red404', 'description' => 'Reconoce a quienes estuvieron presentes en los primeros pasos del foro.'],
        ['slug' => 'equipo-oficial', 'category' => 'Reconocimientos especiales', 'requirement' => 'Integrante del equipo de administración y moderación', 'description' => 'Distingue a quienes administran, moderan y cuidan la comunidad.'],
    ];

    public function run(): void
    {
        $system = User::query()->firstOrCreate(
            ['username' => User::SYSTEM_USERNAME],
            [
                'name' => 'Red404',
                'email' => 'sistema@red404.test',
                'password' => Hash::make(Str::random(40)),
                'email_verified_at' => now(),
                'role' => self::ROLE_NAME,
            ],
        );

        $this->assignSystemRole($system);

        $category = Category::query()->where('slug', 'otra')->firstOrFail();

        $this->removeOldAnnouncements($system);

        $badges = $this->badgeCatalog();
        $welcomeImages = $this->storeWelcomeImages($system);
        $badgeImages = $this->storeBadgeImages($system, $badges);

        $welcomePost = $this->saveAnnouncement(
            $system,
            $category,
            self::WELCOME_TITLE,
            $this->welcomeDocument($welcomeImages),
            'Guía rápida de Red404: explora el inicio en tres columnas, el buscador y los filtros; publica preguntas o aportes, usa el editor enriquecido, comenta, marca soluciones, configura tu perfil y reporta contenido que incumpla las normas.',
            ['guia', 'bienvenida', 'foro'],
        );

        $this->attachImages($welcomePost, $welcomeImages);

        $badgesPost = $this->saveAnnouncement(
            $system,
            $category,
            self::BADGES_TITLE,
            $this->badgesDocument($badges, $badgeImages),
            $this->badgesPlainText($badges),
            ['insignias', 'progreso', 'comunidad'],
        );

        $this->attachImages($badgesPost, $badgeImages);
    }

    /** @param array<string, MediaUpload> $images */
    private function attachImages(Post $post, array $images): void
    {
        MediaUpload::query()
            ->where('post_id', $post->id)
            ->whereNotIn('id', array_map(fn (MediaUpload $image): string => $image->id, $images))
            ->update(['post_id' => null]);

        foreach ($images as $image) {
            $image->forceFill(['post_id' => $post->id])->save();
        }
    }

    private function removeOldAnnouncements(User $system): void
    {
        $titles = [
            '¡Bienvenido a Red404! Así funciona el foro',
            'Insignias de publicaciones: cómo desbloquearlas',
            'Insignias de Red404',
            self::BADGES_TITLE,
        ];

        Post::query()
            ->where('author_id', $system->id)
            ->whereIn('title', $titles)
            ->get()
            ->each(function (Post $post): void {
                MediaUpload::query()->where('post_id', $post->id)->update(['post_id' => null]);
                $post->delete();
            });
    }

    private function assignSystemRole(User $system): void
    {
        Role::query()->firstOrCreate(
            ['name' => self::ROLE_NAME],
            [
                'label' => 'Sistema',
                'description' => 'Cuenta oficial de Red404 para los avisos de la comunidad.',
                'color' => self::SYSTEM_COLOR,
                'post_color_enabled' => true,
                'post_color' => self::SYSTEM_COLOR,
                'guard_name' => 'web',
                'sort_order' => (int) Role::query()->max('sort_order') + 1,
            ],
        );

        $system->forceFill(['role' => self::ROLE_NAME])->save();
        $system->syncRoles([self::ROLE_NAME]);
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  list<string>  $tags
     */
    private function saveAnnouncement(User $system, Category $category, string $title, array $document, string $plainText, array $tags): Post
    {
        app(RichDocument::class)->parse(json_encode($document, JSON_THROW_ON_ERROR));

        $post = Post::query()->firstOrNew(['title' => $title]);
        $post->forceFill([
            'author_id' => $system->id,
            'category_id' => $category->id,
            'type' => Post::CONTRIBUTION,
            'document' => $document,
            'body_text' => $plainText,
            'published_at' => $post->published_at ?? now(),
            'pinned_until' => now()->addHours(self::PIN_HOURS),
            'pin_duration_hours' => self::PIN_HOURS,
        ])->save();

        $tagIds = [];
        foreach ($tags as $tagName) {
            $tag = Tag::query()->firstOrCreate(
                ['key' => Str::slug($tagName)],
                ['name' => ucfirst($tagName), 'is_active' => true],
            );
            $tagIds[] = $tag->id;
        }
        $post->tags()->sync($tagIds);

        return $post;
    }

    /** @return Collection<string, Badge> */
    private function badgeCatalog(): Collection
    {
        $slugs = array_column(self::BADGE_ROWS, 'slug');
        $badges = Badge::query()->whereIn('slug', $slugs)->get()->keyBy('slug');

        foreach ($slugs as $slug) {
            if (! $badges->has($slug)) {
                throw new \RuntimeException('Falta la insignia en el catálogo: '.$slug);
            }
        }

        return $badges;
    }

    /**
     * @param  Collection<string, Badge>  $badges
     * @return array<string, MediaUpload>
     */
    private function storeBadgeImages(User $system, Collection $badges): array
    {
        $images = [];

        foreach (self::BADGE_ROWS as $row) {
            $badge = $badges->get($row['slug']);
            $filename = basename((string) $badge->icon_path);

            if ($filename === '' || ! is_file(database_path('seeders/assets/badges/'.$filename))) {
                throw new \RuntimeException('No se encontró la imagen de la insignia: '.$badge->name);
            }

            $namespace = 'red404-badge-'.$filename;
            $uuid = Uuid::uuid5(Uuid::NAMESPACE_URL, $namespace)->toString();
            $images[$row['slug']] = $this->storeImage($system, $namespace, 'forum-media/'.$uuid.'.webp', 'badges/'.$filename);
        }

        return $images;
    }

    /** @return array<string, MediaUpload> */
    private function storeWelcomeImages(User $system): array
    {
        $images = [];
        foreach (self::WELCOME_IMAGES as $key => $meta) {
            $extension = pathinfo($meta['file'], PATHINFO_EXTENSION);
            $uuid = Uuid::uuid5(Uuid::NAMESPACE_URL, 'red404-welcome-'.$meta['file'])->toString();
            $images[$key] = $this->storeImage($system, 'red404-welcome-'.$meta['file'], 'forum-media/'.$uuid.'.'.$extension, 'welcome/'.$meta['file']);
        }

        return $images;
    }

    private function storeImage(User $system, string $namespace, string $path, string $assetPath): MediaUpload
    {
        $uuid = Uuid::uuid5(Uuid::NAMESPACE_URL, $namespace)->toString();
        $contents = file_get_contents(database_path('seeders/assets/'.$assetPath));

        if ($contents === false) {
            throw new \RuntimeException('No se pudo leer el recurso: '.$assetPath);
        }

        Storage::disk('local')->put($path, $contents);

        $media = MediaUpload::query()->find($uuid) ?? new MediaUpload;
        $media->forceFill(['id' => $uuid, 'user_id' => $system->id, 'path' => $path]);
        $media->save();

        return $media;
    }

    /**
     * @param  array{file: string, alt: string, width: int, height: int}  $meta
     * @return array<string, mixed>
     */
    private function welcomeImage(array $meta, MediaUpload $image, int $scale = 92): array
    {
        return ['type' => 'image', 'attrs' => [
            'src' => '/media/'.$image->id,
            'alt' => $meta['alt'],
            'scale' => $scale,
            'width' => $meta['width'],
            'height' => $meta['height'],
        ]];
    }

    /**
     * @param  array<string, MediaUpload>  $images
     * @return array<string, mixed>
     */
    private function welcomeDocument(array $images): array
    {
        $paragraph = static fn (string $text): array => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]];
        $heading = static fn (string $text): array => ['type' => 'heading', 'attrs' => ['level' => 3], 'content' => [['type' => 'text', 'text' => $text]]];

        $content = [
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Guía rápida de Red404']]],
            $paragraph('Un recorrido por la navegación y las herramientas esenciales para publicar, conversar, cuidar tu perfil y reportar contenido.'),

            $heading('1. Explora el inicio'),
            $paragraph('El inicio reúne tres columnas en pantallas anchas (en el móvil se apilan): a la izquierda, Tipo de publicación (Preguntas o Aportes) y Categorías; en el centro, Publicar, el buscador y la lista de publicaciones; a la derecha, Explorar publicaciones con Todos, Recientes, Más valoradas, Sin resolver, Sin respuestas, Resueltas y Aportes. Usa el buscador para encontrar publicaciones por título, contenido, categoría o etiquetas y combina los filtros de tipo y categoría: puedes activar varios a la vez y pulsar de nuevo para desmarcarlos. Cada fila resume soluciones, Me gusta, tipo, categoría, estado, etiquetas, autor y fecha; pulsa un título para abrir la publicación y usa las migas de pan Foro / Categoría para volver.'),
            $this->welcomeImage(self::WELCOME_IMAGES['home'], $images['home'], 100),

            $heading('2. Crea una publicación'),
            $paragraph('Desde Publicar en el inicio o Crear publicación en tu perfil abres el formulario de Nueva publicación. Escribe un título claro, elige Pregunta para pedir ayuda o Aporte para compartir conocimiento, selecciona una categoría y decide la participación: Abierta permite respuestas y comentarios; Cerrada deja solo lectura.'),
            $this->welcomeImage(self::WELCOME_IMAGES['editor'], $images['editor'], 100),

            $heading('3. Escribe con el editor'),
            $paragraph('El contenido se escribe en el editor enriquecido. La barra del editor agrupa Tabla, texto (párrafo, encabezado, negrita, cursiva, resaltado y alineación), estructura (viñetas, numeración, enlace y cita), código en línea y bloque de código, insertar imagen, deshacer/rehacer y Vista previa. Añade hasta 5 etiquetas y, si quieres continuar después, guarda un borrador.'),
            $this->welcomeImage(self::WELCOME_IMAGES['content'], $images['content'], 100),

            $heading('4. Lee, comenta y marca soluciones'),
            $paragraph('En la publicación verás primero las migas de pan y la cabecera con tipo, categoría, estado, título, autor, fecha y, para quien publicó, Cerrar participación o Abrir participación. Después del contenido están las etiquetas y las acciones de la publicación: Me gusta (en tus propias publicaciones solo se muestra el contador), Guardar, Copiar enlace y Reportar. Si eres autor o autora, también verás Editar publicación (mientras esté abierta) y Eliminar definitivamente. En Comentarios puedes pulsar Comentar y escribir hasta 1 000 caracteres, responder de forma anidada con Responder, reportar comentarios y editar o retirar los tuyos. Si publicaste una pregunta abierta y tienes permiso, cada comentario muestra Marcar como solución o Quitar solución.'),
            $this->welcomeImage(self::WELCOME_IMAGES['comments'], $images['comments'], 100),

            $heading('5. Tu perfil y tu cuenta'),
            $paragraph('Tu perfil público muestra la foto con lápiz que lleva a Mi cuenta → Perfil público, tu nombre, rol, seguidores, insignias, biografía, enlaces GitHub y Sitio web (abren en otra pestaña), fecha de alta y las pestañas Publicaciones, Borradores y Guardados. En el perfil de otra persona verás Seguir perfil (o Dejar de seguir si ya la sigues) con la campana para activar o desactivar sus avisos, y solo la pestaña Publicaciones.'),
            $this->welcomeImage(self::WELCOME_IMAGES['profile'], $images['profile'], 100),
            $paragraph('El botón Más opciones del perfil abre Mi cuenta. El menú lateral se divide en Configuración (Perfil público, Apariencia, Correo electrónico, Contraseña y Sesiones), Actividad (Me gusta, Comentarios, Siguiendo y Seguidores), Accesos (Notificaciones) y Eliminar mi cuenta. En Apariencia eliges Claro, Oscuro o Automático; el tema se guarda en este dispositivo.'),
            $this->welcomeImage(self::WELCOME_IMAGES['appearance'], $images['appearance'], 100),
            $paragraph('En Actividad → Me gusta ves las publicaciones que te gustan; desde el mismo menú puedes entrar a Comentarios, Siguiendo y Seguidores. Las publicaciones que guardaste con Guardar aparecen en tu perfil, en la pestaña Guardados.'),
            $this->welcomeImage(self::WELCOME_IMAGES['liked'], $images['liked'], 100),

            $heading('6. Reporta con contexto'),
            $paragraph('Si una publicación o un comentario no encaja con las normas, pulsa Reportar en sus acciones, elige un motivo (Spam, Acoso, Contenido inapropiado, Fuera de tema, Duplicado, Contenido peligroso u Otro motivo), añade detalle opcional y envía. Solo el equipo de moderación ve quién reportó; en tus propias publicaciones la opción no aparece y, al enviar, la acción cambia a Reportado.'),
            $this->welcomeImage(self::WELCOME_IMAGES['report'], $images['report'], 100),
        ];

        return ['type' => 'doc', 'content' => $content];
    }

    /** @param  Collection<string, Badge>  $badges */
    private function badgesPlainText(Collection $badges): string
    {
        $items = array_map(
            fn (array $row): string => $badges->get($row['slug'])->name.' ('.$row['requirement'].')',
            self::BADGE_ROWS,
        );

        return 'Insignias de Red404: '.implode('; ', $items).'.';
    }

    /**
     * @param  Collection<string, Badge>  $badges
     * @param  array<string, MediaUpload>  $images
     * @return array<string, mixed>
     */
    private function badgesDocument(Collection $badges, array $images): array
    {
        $headers = ['Insignia', 'Nombre oficial', 'Cómo se consigue', 'Requisito'];
        $cell = static fn (string $text, bool $isHeader = false): array => [
            'type' => $isHeader ? 'tableHeader' : 'tableCell',
            'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]]],
        ];
        $table = static fn (array $rows): array => [
            'type' => 'table',
            'attrs' => ['variant' => 'badge-catalog'],
            'content' => $rows,
        ];
        $tables = [];
        $rows = [];
        $currentCategory = null;

        foreach (self::BADGE_ROWS as $badgeRow) {
            if ($badgeRow['category'] !== $currentCategory) {
                if ($currentCategory !== null) {
                    $tables[] = $table($rows);
                }

                $currentCategory = $badgeRow['category'];
                $rows = [
                    ['type' => 'tableRow', 'content' => [[
                        'type' => 'tableHeader',
                        'attrs' => ['colspan' => count($headers), 'align' => 'center'],
                        'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $currentCategory]]]],
                    ]]],
                    ['type' => 'tableRow', 'content' => array_map(fn (string $heading): array => $cell($heading, true), $headers)],
                ];
            }

            $badge = $badges->get($badgeRow['slug']);
            $image = $images[$badgeRow['slug']];
            $badgeCell = [
                'type' => 'tableCell',
                'content' => [
                    ['type' => 'image', 'attrs' => [
                        'src' => '/media/'.$image->id,
                        'alt' => 'Insignia '.$badge->name,
                        'width' => 48,
                        'height' => 48,
                        'float' => 'left',
                        'pixelated' => true,
                    ]],
                ],
            ];
            $rows[] = ['type' => 'tableRow', 'content' => [
                $badgeCell,
                $cell($badge->name),
                $cell($badgeRow['description']),
                $cell($badgeRow['requirement']),
            ]];
        }

        $tables[] = $table($rows);

        return ['type' => 'doc', 'content' => [
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Insignias de Red404']]],
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Las insignias reconocen la participación y el cuidado de la comunidad. Explora cada categoría para conocer sus requisitos.']]],
            ...$tables,
        ]];
    }
}

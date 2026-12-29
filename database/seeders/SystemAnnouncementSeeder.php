<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MediaUpload;
use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use App\Support\RichDocument;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

class SystemAnnouncementSeeder extends Seeder
{
    private const TITLE = 'Insignias de publicaciones: cómo desbloquearlas';

    private const PIN_HOURS = 8760;

    private const ROLE_NAME = 'system';

    private const ROLE_LABEL = 'Sistema';

    /** Color de la línea de publicaciones de la cuenta de sistema. */
    private const SYSTEM_COLOR = '#E5A322';

    /** @var list<array{name: string, requirement: string, image: string, scale: int, float: string, blurb: string}> */
    private const LEVELS = [
        [
            'name' => 'La chispa inicial',
            'requirement' => '3 publicaciones',
            'image' => 'nivel-chispa.webp',
            'scale' => 32,
            'float' => 'left',
            'blurb' => 'La primera chispa enciende la conversación: tres publicaciones y la insignia se queda en tu perfil.',
        ],
        [
            'name' => 'Tejedor de ideas',
            'requirement' => '10 publicaciones',
            'image' => 'nivel-tejedor.webp',
            'scale' => 32,
            'float' => 'right',
            'blurb' => 'Tus preguntas y respuestas ya conectan a otras personas: diez publicaciones para tejer la comunidad.',
        ],
        [
            'name' => 'Faro de la comunidad',
            'requirement' => '25 publicaciones',
            'image' => 'nivel-faro.webp',
            'scale' => 32,
            'float' => 'left',
            'blurb' => 'Tu constancia orienta a quienes llegan después: veinticinco publicaciones para encender el faro.',
        ],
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
        $images = $this->storeImages($system);
        $document = $this->document($images);

        $post = Post::query()->firstOrNew(['title' => self::TITLE]);
        $post->forceFill([
            'author_id' => $system->id,
            'category_id' => $category->id,
            'type' => Post::CONTRIBUTION,
            'document' => $document,
            'body_text' => $this->plainText(),
            'published_at' => $post->published_at ?? now(),
        ])->save();

        $post->forceFill([
            'pinned_until' => now()->addHours(self::PIN_HOURS),
            'pin_duration_hours' => self::PIN_HOURS,
        ])->save();

        foreach ($images as $image) {
            $image->forceFill(['post_id' => $post->id])->save();
        }
    }

    private function assignSystemRole(User $system): void
    {
        Role::query()->firstOrCreate(
            ['name' => self::ROLE_NAME],
            [
                'label' => self::ROLE_LABEL,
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

    /** @return list<MediaUpload> */
    private function storeImages(User $system): array
    {
        return array_map(function (array $level) use ($system): MediaUpload {
            $uuid = Uuid::uuid5(Uuid::NAMESPACE_URL, 'red404-badge-'.$level['image'])->toString();
            $path = 'forum-media/'.$uuid.'.webp';
            $contents = file_get_contents(database_path('seeders/assets/badges/'.$level['image']));

            if ($contents === false) {
                throw new \RuntimeException('No se pudo leer la imagen de insignia: '.$level['image']);
            }

            Storage::disk('local')->put($path, $contents);

            $media = MediaUpload::query()->find($uuid) ?? new MediaUpload;
            $media->forceFill([
                'id' => $uuid,
                'user_id' => $system->id,
                'path' => $path,
            ]);

            return $media;
        }, self::LEVELS);
    }

    /**
     * @param  list<MediaUpload>  $images
     * @return array<string, mixed>
     */
    private function document(array $images): array
    {
        $content = [
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Insignias de publicaciones']]],
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Publicar en Red404 tiene premio: la familia Publicaciones tiene tres niveles que se otorgan solos. Solo tienes que publicar y la insignia llega.']]],
        ];

        foreach (self::LEVELS as $index => $level) {
            $content[] = ['type' => 'image', 'attrs' => [
                'src' => '/media/'.$images[$index]->id,
                'alt' => $level['name'],
                'scale' => $level['scale'],
                'float' => $level['float'],
                'width' => 24,
                'height' => 24,
                'pixelated' => true,
            ]];
            $content[] = ['type' => 'paragraph', 'content' => [[
                'type' => 'text',
                'text' => $level['name'].' — '.$level['requirement'].'. '.$level['blurb'],
            ]]];
        }

        $content[] = ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Las insignias no se pierden: una vez conseguidas permanecen en tu perfil para siempre. Empieza con la primera.']]];
        $document = ['type' => 'doc', 'content' => $content];

        app(RichDocument::class)->parse(json_encode($document, JSON_THROW_ON_ERROR));

        return $document;
    }

    private function plainText(): string
    {
        $levels = implode(' ', array_map(
            fn (array $level): string => $level['name'].' ('.$level['requirement'].')',
            self::LEVELS,
        ));

        return 'Insignias de publicaciones. Publica en Red404 y desbloquea las tres insignias permanentes de la familia Publicaciones: '.$levels.'. Las insignias no se pierden.';
    }
}

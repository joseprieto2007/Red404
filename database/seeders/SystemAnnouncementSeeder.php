<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MediaUpload;
use App\Models\Post;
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

    /** @var list<array{name: string, requirement: string, image: string}> */
    private const LEVELS = [
        ['name' => 'La chispa inicial', 'requirement' => '3 publicaciones', 'image' => 'nivel-chispa.webp'],
        ['name' => 'Tejedor de ideas', 'requirement' => '10 publicaciones', 'image' => 'nivel-tejedor.webp'],
        ['name' => 'Faro de la comunidad', 'requirement' => '25 publicaciones', 'image' => 'nivel-faro.webp'],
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
                'role' => User::ROLE_USER,
            ],
        );

        $category = Category::query()->where('slug', 'otra')->firstOrFail();
        $images = $this->storeImages($system);
        $document = $this->document($images);

        $post = Post::query()->firstOrCreate(
            ['title' => self::TITLE],
            [
                'author_id' => $system->id,
                'category_id' => $category->id,
                'type' => Post::CONTRIBUTION,
                'document' => $document,
                'body_text' => $this->plainText(),
                'published_at' => now(),
            ],
        );

        $post->forceFill([
            'pinned_until' => now()->addHours(self::PIN_HOURS),
            'pin_duration_hours' => self::PIN_HOURS,
        ])->save();

        foreach ($images as $image) {
            $image->forceFill(['post_id' => $post->id])->save();
        }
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
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Publica en Red404 y desbloquea estas insignias permanentes. Cada una se otorga automáticamente al alcanzar el número de publicaciones indicado:']]],
        ];

        foreach (self::LEVELS as $index => $level) {
            $content[] = ['type' => 'image', 'attrs' => ['src' => '/media/'.$images[$index]->id, 'alt' => $level['name']]];
            $content[] = ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $level['name'].' — '.$level['requirement'].'.']]];
        }

        $content[] = ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Las insignias no se pierden: una vez obtenidas, permanecen en tu perfil para siempre.']]];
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

        return 'Insignias de publicaciones. Publica en Red404 y desbloquea insignias permanentes: '.$levels.'. Las insignias no se pierden.';
    }
}

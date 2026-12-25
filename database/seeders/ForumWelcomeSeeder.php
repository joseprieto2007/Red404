<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ForumWelcomeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $this->call(ForumCatalogSeeder::class);

        $author = $this->user('404', '404', '404@red404.test');
        $tester = $this->user('Test', 'test', 'test@red404.test');
        $helper = $this->user('Demo', 'demo', 'demo@red404.test');

        $category = Category::where('slug', 'programacion-general')->firstOrFail();
        $title = 'Bienvenido a Red404';
        $paragraphs = [
            'Te damos la bienvenida a Red404, un espacio para compartir dudas, respuestas y aprendizajes sobre programación.',
            'Explora las categorías, presenta tu proyecto o lanza tu primera pregunta. Si algo no queda claro, cuéntanoslo con detalle para que la comunidad pueda ayudarte.',
            'Antes de participar, recuerda ser respetuoso con el resto de personas y marcar como respuesta aquello que resuelva tu duda.',
        ];

        $post = Post::query()
            ->where('author_id', $author->id)
            ->where('title', $title)
            ->first();

        if ($post === null) {
            $post = new Post([
                'category_id' => $category->id,
                'type' => Post::CONTRIBUTION,
                'title' => $title,
                'document' => $this->document($paragraphs),
                'body_text' => implode("\n\n", $paragraphs),
                'published_at' => now(),
            ]);
            $post->author()->associate($author);
            $post->save();
        }

        $tagIds = Tag::whereIn('key', ['php', 'laravel'])->pluck('id')->all();
        $post->tags()->syncWithoutDetaching($tagIds);
        $post->likes()->syncWithoutDetaching([$tester->id, $helper->id]);

        $this->comment(
            $post,
            $helper,
            'Otro comentario de prueba para comprobar que se muestran varios hilos en la misma publicación.',
        );

        $marked = $this->comment(
            $post,
            $tester,
            'Comentario de prueba: gracias por la bienvenida. Esta respuesta está marcada para comprobar cómo se ve.',
            isAnswer: true,
        );

        $reply = $this->comment(
            $post,
            $helper,
            'Comentario de prueba anidado: también funciona responder a una respuesta.',
            parent: $marked,
            replyTo: $marked,
        );

        $this->comment(
            $post,
            $author,
            'Gracias por pasaros. ¡Nos vemos por el foro!',
            parent: $marked,
            replyTo: $reply,
        );
    }

    private function user(string $name, string $username, string $email): User
    {
        $user = User::firstOrCreate(
            ['username' => $username],
            ['name' => $name, 'email' => $email, 'password' => Str::random(40)],
        );

        if (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }

    /**
     * @param  list<string>  $paragraphs
     * @return array<string, mixed>
     */
    private function document(array $paragraphs): array
    {
        return [
            'type' => 'doc',
            'content' => array_map(fn (string $text): array => [
                'type' => 'paragraph',
                'content' => [['type' => 'text', 'text' => $text]],
            ], $paragraphs),
        ];
    }

    private function comment(
        Post $post,
        User $author,
        string $body,
        ?Comment $parent = null,
        ?Comment $replyTo = null,
        bool $isAnswer = false,
    ): Comment {
        $comment = Comment::query()
            ->where('post_id', $post->id)
            ->where('body', $body)
            ->first();

        if ($comment === null) {
            $comment = $post->threadComments()->make(['body' => $body, 'is_answer' => $isAnswer]);
            $comment->author()->associate($author);
            $comment->parent()->associate($parent);
            if ($replyTo !== null) {
                $comment->replyTo()->associate($replyTo);
            }
            $comment->save();

            return $comment;
        }

        $comment->fill([
            'is_answer' => $isAnswer,
            'parent_id' => $parent?->id,
            'reply_to_id' => $replyTo?->id,
        ]);

        if ($comment->isDirty()) {
            $comment->save();
        }

        return $comment;
    }
}

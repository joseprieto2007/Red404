<?php

namespace App\Support;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BadgeConditionCatalog
{
    public const MANUAL = 'manual';

    public const ROLE = 'role';

    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        return [
            self::MANUAL => self::definition('Asignación manual', 'El administrador decide cuándo otorgarla.', 'none', null, 'manual', []),
            self::ROLE => self::definition('Pertenencia a un rol', 'Se otorga a usuarios que pertenezcan a uno de los roles seleccionados.', 'roles', null, 'roles', ['user-role-changed']),
            'posts_count' => self::definition('Publicaciones publicadas', 'Cuenta publicaciones visibles del usuario. No incluye borradores, ocultas ni eliminadas.', 'integer', 'publicaciones', 'posts', ['post-published']),
            'questions_count' => self::definition('Preguntas publicadas', 'Cuenta preguntas visibles publicadas por el usuario.', 'integer', 'preguntas', 'posts', ['post-published']),
            'contributions_count' => self::definition('Aportes publicados', 'Cuenta aportes visibles publicados por el usuario.', 'integer', 'aportes', 'posts', ['post-published']),
            'comments_count' => self::definition('Comentarios realizados', 'Cuenta comentarios visibles del usuario.', 'integer', 'comentarios', 'comments', ['comment-created', 'comment-deleted']),
            'replies_count' => self::definition('Respuestas a comentarios', 'Cuenta comentarios visibles que responden a otro comentario.', 'integer', 'respuestas', 'comments', ['comment-created', 'comment-deleted']),
            'answers_count' => self::definition('Respuestas publicadas', 'Cuenta respuestas visibles publicadas por el usuario.', 'integer', 'respuestas', 'answers', ['answer-published']),
            'solutions_count' => self::definition('Soluciones marcadas', 'Cuenta comentarios visibles del usuario marcados como solución.', 'integer', 'soluciones', 'answers', ['solution-changed']),
            'resolved_posts_count' => self::definition('Preguntas propias resueltas', 'Cuenta preguntas propias visibles que tienen un comentario marcado como solución.', 'integer', 'preguntas resueltas', 'posts', ['solution-changed']),
            'likes_received_count' => self::definition('Me gusta recibidos', 'Cuenta Me gusta recibidos en publicaciones y respuestas visibles del usuario.', 'integer', 'Me gusta', 'likes', ['like-changed']),
            'followers_count' => self::definition('Seguidores', 'Cuenta seguidores actuales del usuario.', 'integer', 'seguidores', 'followers', ['follow-changed']),
            'bookmarks_received_count' => self::definition('Publicaciones guardadas por otros', 'Cuenta guardados de otros usuarios sobre publicaciones visibles del usuario.', 'integer', 'guardados', 'bookmarks', ['bookmark-changed']),
            'account_age_days' => self::definition('Antigüedad en días', 'Días completos desde el registro de la cuenta.', 'integer', 'días', 'age', []),
            'account_age_months' => self::definition('Antigüedad en meses', 'Meses completos desde el registro de la cuenta.', 'integer', 'meses', 'age', []),
            'account_age_years' => self::definition('Antigüedad en años', 'Años completos desde el registro de la cuenta.', 'integer', 'años', 'age', []),
        ];
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        return collect(self::all())->mapWithKeys(fn (array $definition, string $key): array => [$key => $definition['label']])->all();
    }

    /** @return array<string, array<string, array<string, mixed>>> */
    public static function grouped(): array
    {
        $groups = [];
        foreach (self::all() as $key => $definition) {
            $groups[$definition['group']][$key] = $definition;
        }

        return $groups;
    }

    /** @return list<string> */
    public static function numericKeys(): array
    {
        $keys = collect(self::all())
            ->filter(fn (array $definition): bool => $definition['data_type'] === 'integer')
            ->keys()->values()->all();

        /** @var list<string> $keys */
        return $keys;
    }

    /** @return array<string, mixed> */
    public static function get(string $key): array
    {
        return self::all()[$key] ?? throw ValidationException::withMessages(['rule_type' => 'La condición seleccionada no existe.']);
    }

    /** @return list<string> */
    public static function variablesFor(string $key): array
    {
        return self::get($key)['variables'];
    }

    public static function value(User $user, string $key): int
    {
        return match ($key) {
            'posts_count' => Post::visible()->where('author_id', $user->id)->count(),
            'questions_count' => Post::visible()->where('author_id', $user->id)->where('type', Post::QUESTION)->count(),
            'contributions_count' => Post::visible()->where('author_id', $user->id)->where('type', Post::CONTRIBUTION)->count(),
            'comments_count' => Comment::visible()->where('author_id', $user->id)->count(),
            'replies_count' => Comment::visible()->where('author_id', $user->id)->whereNotNull('parent_id')->count(),
            'answers_count' => Answer::visible()->where('author_id', $user->id)->count(),
            'solutions_count' => Comment::visible()->where('author_id', $user->id)->where('is_answer', true)->count(),
            'resolved_posts_count' => Post::visible()->where('author_id', $user->id)->whereHas('markedComments')->count(),
            'likes_received_count' => self::receivedLikes($user),
            'followers_count' => $user->followers()->count(),
            'bookmarks_received_count' => self::receivedBookmarks($user),
            'account_age_days' => self::accountAge($user, 'days'),
            'account_age_months' => self::accountAge($user, 'months'),
            'account_age_years' => self::accountAge($user, 'years'),
            default => 0,
        };
    }

    public static function validateLegend(string $legend, string $key): void
    {
        preg_match_all('/\{([a-z_]+)\}/', $legend, $matches);
        foreach (array_unique($matches[1]) as $variable) {
            if (! in_array($variable, self::variablesFor($key), true)) {
                throw ValidationException::withMessages(['description' => "La variable {{$variable}} no está disponible para esta condición."]);
            }
        }
    }

    /** @return array<string, mixed> */
    /**
     * @param  list<string>  $events
     * @return array{
     *     label: string,
     *     description: string,
     *     data_type: string,
     *     unit: string|null,
     *     group: string,
     *     events: list<string>,
     *     variables: list<string>
     * }
     */
    private static function definition(string $label, string $description, string $dataType, ?string $unit, string $group, array $events): array
    {
        return [
            'label' => $label,
            'description' => $description,
            'data_type' => $dataType,
            'unit' => $unit,
            'group' => $group,
            'events' => $events,
            'variables' => $dataType === 'integer'
                ? [
                    'cantidad', 'progreso', 'faltantes', 'usuario', 'otorgadas', 'unidad',
                    'familia', 'nivel', 'total_niveles', 'siguiente_nivel', 'siguiente_insignia',
                    'siguiente_requisito', 'faltantes_siguiente',
                ]
                : ['usuario', 'otorgadas'],
        ];
    }

    private static function receivedLikes(User $user): int
    {
        return DB::table('post_likes')
            ->join('posts', 'posts.id', '=', 'post_likes.post_id')
            ->where('posts.author_id', $user->id)
            ->whereNotNull('posts.published_at')->whereNull('posts.hidden_at')->whereNull('posts.deleted_at')
            ->count()
            + DB::table('answer_likes')
                ->join('answers', 'answers.id', '=', 'answer_likes.answer_id')
                ->join('posts', 'posts.id', '=', 'answers.post_id')
                ->where('answers.author_id', $user->id)
                ->whereNull('answers.hidden_at')->whereNull('answers.deleted_at')
                ->whereNotNull('posts.published_at')->whereNull('posts.hidden_at')->whereNull('posts.deleted_at')
                ->count();
    }

    private static function receivedBookmarks(User $user): int
    {
        return DB::table('bookmarks')
            ->join('posts', 'posts.id', '=', 'bookmarks.post_id')
            ->where('posts.author_id', $user->id)
            ->whereNotNull('posts.published_at')->whereNull('posts.hidden_at')->whereNull('posts.deleted_at')
            ->count();
    }

    private static function accountAge(User $user, string $unit): int
    {
        if (! $user->created_at instanceof CarbonInterface) {
            return 0;
        }

        return match ($unit) {
            'days' => (int) $user->created_at->diffInDays(now()),
            'months' => (int) $user->created_at->diffInMonths(now()),
            'years' => (int) $user->created_at->diffInYears(now()),
            default => 0,
        };
    }
}

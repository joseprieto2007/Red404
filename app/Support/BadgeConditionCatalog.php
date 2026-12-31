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
            'account_number' => self::definition('Primeras cuentas', 'Se otorga a las cuentas más antiguas. Indica el número máximo de cuenta; por ejemplo, 20 otorga la insignia a las primeras 20 cuentas registradas, sin contar la cuenta del sistema.', 'integer', 'cuentas', 'account', ['user-registered'], 'lte', false),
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

    /** @return list<string> */
    public static function familyKeys(): array
    {
        $keys = collect(self::all())
            ->filter(fn (array $definition): bool => $definition['data_type'] === 'integer' && $definition['comparison'] === 'gte')
            ->keys()->values()->all();

        /** @var list<string> $keys */
        return $keys;
    }

    public static function meetsRequirement(string $ruleType, int $progress, ?int $requirement): bool
    {
        if ($requirement === null) {
            return false;
        }

        return self::get($ruleType)['comparison'] === 'lte'
            ? $progress <= $requirement
            : $progress >= $requirement;
    }

    /** @return array<string, mixed> */
    public static function get(string $key): array
    {
        return self::all()[$key] ?? throw ValidationException::withMessages(['rule_type' => 'La condición seleccionada no existe.']);
    }

    public static function value(User $user, string $key): int
    {
        return self::values($user, [$key])[$key] ?? 0;
    }

    /**
     * Resolve several metrics at once, grouping related counters into shared aggregates.
     *
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    public static function values(User $user, array $keys): array
    {
        $requested = array_fill_keys($keys, 0);
        $values = [];

        if (array_intersect(['posts_count', 'questions_count', 'contributions_count'], $keys) !== []) {
            $byType = Post::visible()->where('author_id', $user->id)
                ->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');
            $values['posts_count'] = (int) $byType->sum();
            $values['questions_count'] = (int) ($byType[Post::QUESTION] ?? 0);
            $values['contributions_count'] = (int) ($byType[Post::CONTRIBUTION] ?? 0);
        }

        if (array_intersect(['comments_count', 'replies_count', 'solutions_count'], $keys) !== []) {
            $totals = Comment::visible()->where('author_id', $user->id)
                ->selectRaw('count(*) as total, sum(case when parent_id is not null then 1 else 0 end) as replies, sum(case when is_answer = 1 then 1 else 0 end) as solutions')
                ->toBase()
                ->first();
            $values['comments_count'] = (int) ($totals->total ?? 0);
            $values['replies_count'] = (int) ($totals->replies ?? 0);
            $values['solutions_count'] = (int) ($totals->solutions ?? 0);
        }

        if (isset($requested['resolved_posts_count'])) {
            $values['resolved_posts_count'] = (int) Post::visible()->where('author_id', $user->id)->whereHas('markedComments')->count();
        }
        if (isset($requested['likes_received_count'])) {
            $values['likes_received_count'] = self::receivedLikes($user);
        }
        if (isset($requested['answers_count'])) {
            $values['answers_count'] = (int) Answer::visible()->where('author_id', $user->id)->count();
        }
        if (isset($requested['followers_count'])) {
            $values['followers_count'] = $user->followers()->count();
        }
        if (isset($requested['bookmarks_received_count'])) {
            $values['bookmarks_received_count'] = self::receivedBookmarks($user);
        }

        if (isset($requested['account_number'])) {
            $values['account_number'] = User::query()
                ->where('id', '<=', $user->id)
                ->where('username', '!=', User::SYSTEM_USERNAME)
                ->count();
        }

        $values['account_age_days'] = self::accountAge($user, 'days');
        $values['account_age_months'] = self::accountAge($user, 'months');
        $values['account_age_years'] = self::accountAge($user, 'years');

        return array_intersect_key($values, $requested) + $requested;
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
     *     comparison: string,
     *     requires_verified_email: bool
     * }
     */
    private static function definition(
        string $label,
        string $description,
        string $dataType,
        ?string $unit,
        string $group,
        array $events,
        string $comparison = 'gte',
        bool $requiresVerifiedEmail = true,
    ): array {
        return [
            'label' => $label,
            'description' => $description,
            'data_type' => $dataType,
            'unit' => $unit,
            'group' => $group,
            'events' => $events,
            'comparison' => $comparison,
            'requires_verified_email' => $requiresVerifiedEmail,
        ];
    }

    private static function receivedLikes(User $user): int
    {
        return (int) DB::query()
            ->selectRaw(
                '(select count(*) from post_likes inner join posts on posts.id = post_likes.post_id'
                .' where posts.author_id = ? and posts.published_at is not null and posts.hidden_at is null and posts.deleted_at is null)'
                .' + (select count(*) from answer_likes inner join answers on answers.id = answer_likes.answer_id'
                .' inner join posts on posts.id = answers.post_id'
                .' where answers.author_id = ? and answers.hidden_at is null and answers.deleted_at is null'
                .' and posts.published_at is not null and posts.hidden_at is null and posts.deleted_at is null) as total',
                [$user->id, $user->id],
            )
            ->value('total');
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

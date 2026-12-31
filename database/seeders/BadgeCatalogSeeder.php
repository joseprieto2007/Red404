<?php

namespace Database\Seeders;

use App\Actions\EvaluateBadgeConditions;
use App\Models\Badge;
use App\Models\BadgeFamily;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BadgeCatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $family = BadgeFamily::query()->updateOrCreate(
            ['slug' => 'publicaciones'],
            [
                'name' => 'Publicaciones',
                'description' => 'Reconocimientos por la participación en el foro mediante la creación de preguntas y aportes.',
                'rule_type' => 'posts_count',
                'is_active' => true,
                'is_permanent' => false,
                'notifications_enabled' => true,
            ],
        );

        $solutionsFamily = BadgeFamily::query()->updateOrCreate(
            ['slug' => 'soluciones'],
            [
                'name' => 'Soluciones',
                'description' => 'Reconocimientos por marcar respuestas útiles y aportar soluciones a la comunidad.',
                'rule_type' => 'solutions_count',
                'is_active' => true,
                'is_permanent' => false,
                'notifications_enabled' => true,
            ],
        );

        $precursor = $this->upsertBadge('Usuario Precursor', [
            'description' => 'Toda comunidad comienza con una voz. Se otorga a quienes formaron parte de los primeros pasos de Red404 y contribuyeron a dar vida a este proyecto.',
            'color' => '#ce9638',
            'is_permanent' => true,
            'rule_type' => 'account_number',
            'rule_value' => 20,
            'rule_values' => null,
            'family_id' => null,
            'sort_order' => 1,
            'icon_svg' => $this->icon('star'),
            'icon_path' => $this->seedImage('usuario-precursor.webp'),
        ]);

        $this->upsertBadge('Equipo Oficial', [
            'description' => 'Forma parte del equipo de administración y moderación de Red404, encargado de mantener el orden y cuidar la comunidad.',
            'color' => '#0757b5',
            'is_permanent' => true,
            'rule_type' => 'role',
            'rule_value' => null,
            'rule_values' => ['administrator', 'moderator'],
            'family_id' => null,
            'sort_order' => 0,
            'icon_svg' => $this->icon('shield'),
            'icon_path' => $this->seedImage('equipo-oficial.webp'),
        ]);

        $levels = [
            ['name' => 'La chispa inicial', 'description' => 'Toda comunidad comienza con una voz. Se otorga al publicar 10 posts y dar el primer paso para abrir la conversación en Red404.', 'color' => '#C67842', 'rule_value' => 10, 'sort_order' => 2, 'icon' => 'spark', 'image' => 'nivel-chispa.webp'],
            ['name' => 'Tejedor de ideas', 'description' => 'Tus palabras ya conectan preguntas, experiencias y respuestas. Se otorga al publicar 50 posts que aporten valor a la conversación.', 'color' => '#748EB2', 'rule_value' => 50, 'sort_order' => 3, 'icon' => 'nodes', 'image' => 'nivel-tejedor.webp'],
            ['name' => 'Faro de la comunidad', 'description' => 'Tu constancia orienta a quienes llegan después. Se otorga al publicar 100 posts y convertir tu experiencia en conocimiento compartido.', 'color' => '#E5A322', 'rule_value' => 100, 'sort_order' => 4, 'icon' => 'beacon', 'image' => 'nivel-faro.webp'],
        ];

        DB::transaction(function () use ($family, $levels): void {
            /**
             * El índice único (family_id, rule_value) se valida fila por fila, por lo que
             * hay que liberar los umbrales previos antes de reasignarlos.
             */
            DB::table('badges')->where('family_id', $family->id)->update(['rule_value' => null]);

            foreach ($levels as $level) {
                $this->upsertBadge($level['name'], [
                    'description' => $level['description'],
                    'color' => $level['color'],
                    'is_permanent' => false,
                    'rule_type' => 'posts_count',
                    'rule_value' => $level['rule_value'],
                    'rule_values' => null,
                    'family_id' => $family->id,
                    'sort_order' => $level['sort_order'],
                    'icon_svg' => $this->icon($level['icon']),
                    'icon_path' => $this->seedImage($level['image']),
                ]);
            }
        });

        $solutionLevels = [
            ['name' => 'Primeras soluciones', 'description' => 'Reconoce tus primeros comentarios marcados como solución y la ayuda que has ofrecido a la comunidad.', 'color' => '#748EB2', 'rule_value' => 5, 'sort_order' => 5, 'icon' => 'answer', 'image' => 'soluciones-5.webp'],
            ['name' => 'Soluciones útiles', 'description' => 'Reconoce una participación constante que convierte respuestas claras en soluciones visibles para Red404.', 'color' => '#7DA2C4', 'rule_value' => 15, 'sort_order' => 6, 'icon' => 'answer', 'image' => 'soluciones-15.webp'],
            ['name' => 'Referente por soluciones', 'description' => 'Reconoce a quienes ayudan con frecuencia y ya acumulan treinta comentarios marcados como solución.', 'color' => '#2DAA88', 'rule_value' => 30, 'sort_order' => 7, 'icon' => 'answer', 'image' => 'soluciones-30.webp'],
        ];

        DB::transaction(function () use ($solutionsFamily, $solutionLevels): void {
            DB::table('badges')->where('family_id', $solutionsFamily->id)->update(['rule_value' => null]);

            foreach ($solutionLevels as $level) {
                $this->upsertBadge($level['name'], [
                    'description' => $level['description'],
                    'color' => $level['color'],
                    'is_permanent' => false,
                    'rule_type' => 'solutions_count',
                    'rule_value' => $level['rule_value'],
                    'rule_values' => null,
                    'family_id' => $solutionsFamily->id,
                    'sort_order' => $level['sort_order'],
                    'icon_svg' => $this->icon($level['icon']),
                    'icon_path' => $this->seedImage($level['image']),
                ]);
            }
        });

        app(EvaluateBadgeConditions::class)->forBadge($precursor->fresh());
    }

    /** @param array<string, mixed> $attributes */
    private function upsertBadge(string $name, array $attributes): Badge
    {
        return Badge::query()->updateOrCreate(
            ['name' => $name],
            ['slug' => Str::slug($name), 'is_active' => true, 'icon_path' => null, ...$attributes],
        );
    }

    private function seedImage(string $filename): string
    {
        $contents = file_get_contents(database_path('seeders/assets/badges/'.$filename));

        if ($contents === false) {
            throw new \RuntimeException("No se pudo leer la imagen de insignia: {$filename}");
        }

        $path = 'badges/'.$filename;
        Storage::disk('local')->put($path, $contents);

        return $path;
    }

    private function icon(string $type): string
    {
        $path = match ($type) {
            'shield' => '<path d="M12 3 19 6v5c0 4.5-2.8 8.2-7 10-4.2-1.8-7-5.5-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/>',
            'spark' => '<path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/><path d="m19 16 .7 2.3L22 19l-2.3.7L19 22l-.7-2.3L16 19l2.3-.7L19 16Z"/>',
            'nodes' => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 11 7.5-4M8.2 13l7.5 4"/>',
            'beacon' => '<path d="M12 3v18M7 21h10M8 17h8M9 13h6M10 9h4"/><path d="M5 5a10 10 0 0 1 14 0M2.5 2.5a13.5 13.5 0 0 1 19 0"/>',
            default => '<circle cx="12" cy="12" r="8"/><path d="m12 7 1.5 3.5L17 12l-3.5 1.5L12 17l-1.5-3.5L7 12l3.5-1.5L12 7Z"/>',
        };

        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">'.$path.'</svg>';
    }
}

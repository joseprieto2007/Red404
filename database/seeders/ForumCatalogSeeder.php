<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ForumCatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Desarrollo web',
            'Desarrollo móvil',
            'Bases de datos',
            'Algoritmos',
            'Seguridad',
            'Otra',
            'Herramientas de desarrollo',
            'Programación general',
        ];
        DB::table('categories')
            ->where('slug', 'algoritmos-y-estructuras-de-datos')
            ->update(['slug' => 'algoritmos', 'name' => 'Algoritmos', 'updated_at' => now()]);

        DB::table('categories')->insertOrIgnore(array_map(fn (string $name): array => [
            'slug' => Str::slug($name),
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ], $categories));

    }
}

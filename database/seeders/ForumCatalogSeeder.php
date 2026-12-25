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
            'Desarrollo de escritorio',
            'Bases de datos',
            'Algoritmos',
            'Sistemas operativos',
            'Infraestructura y DevOps',
            'Seguridad',
            'Otra',
            'Herramientas de desarrollo',
            'Programación general',
        ];
        $tags = ['PHP', 'Laravel', 'JavaScript', 'TypeScript', 'Python', 'Java', 'C#', 'C++', 'SQL', 'MySQL', 'Git', 'Linux', 'Docker', 'HTML', 'CSS', 'React'];

        DB::table('categories')
            ->where('slug', 'algoritmos-y-estructuras-de-datos')
            ->update(['slug' => 'algoritmos', 'name' => 'Algoritmos', 'updated_at' => now()]);

        DB::table('categories')->insertOrIgnore(array_map(fn (string $name): array => [
            'slug' => Str::slug($name),
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ], $categories));

        DB::table('tags')->insertOrIgnore(array_map(fn (string $name): array => [
            'key' => Str::lower($name),
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ], $tags));
    }
}

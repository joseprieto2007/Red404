<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('title');
            $table->unique('slug');
        });

        // Esta versión reemplaza las guías anteriores por una única guía comunitaria.
        // La producción de este proyecto solo contiene contenido del sistema en este punto.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            DB::table('posts')->delete();
            DB::statement('ALTER TABLE posts AUTO_INCREMENT = 1');
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        } else {
            DB::table('posts')->delete();
        }
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};

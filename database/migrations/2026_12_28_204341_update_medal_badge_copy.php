<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('badges')->where('name', 'Bronce')->update([
            'name' => 'Bronce · Primeros pasos',
            'description' => 'Reconoce tus primeros aportes y tu decisión de entrar en la conversación de Red404.',
        ]);

        DB::table('badges')->where('name', 'Plata')->update([
            'name' => 'Plata · Participación destacada',
            'description' => 'Tu participación aporta valor a la comunidad y ayuda a mantener vivas las conversaciones.',
        ]);

        DB::table('badges')->where('name', 'Oro')->update([
            'name' => 'Oro · Referente de la comunidad',
            'description' => 'Tu constancia te convierte en un referente y deja una huella duradera en Red404.',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('badges')->where('name', 'Bronce · Primeros pasos')->update([
            'name' => 'Bronce',
            'description' => 'Otorgada por iniciar conversaciones en Red404 mediante la publicación de preguntas y aportes.',
        ]);

        DB::table('badges')->where('name', 'Plata · Participación destacada')->update([
            'name' => 'Plata',
            'description' => 'Otorgada por compartir dudas, experiencias y conocimientos con la comunidad.',
        ]);

        DB::table('badges')->where('name', 'Oro · Referente de la comunidad')->update([
            'name' => 'Oro',
            'description' => 'Otorgada en reconocimiento a tu participación constante y generosa en el foro.',
        ]);
    }
};

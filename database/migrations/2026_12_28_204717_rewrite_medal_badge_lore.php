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
        DB::table('badges')->where('name', 'Bronce · Primeros pasos')->update([
            'name' => 'La chispa inicial',
            'description' => 'Toda comunidad comienza con una voz. Esta insignia reconoce el momento en que decidiste abrir la conversación y aportar a Red404.',
        ]);

        DB::table('badges')->where('name', 'Plata · Participación destacada')->update([
            'name' => 'Tejedor de ideas',
            'description' => 'Tus palabras ya conectan preguntas, experiencias y respuestas. Esta insignia celebra la huella que dejas en la conversación.',
        ]);

        DB::table('badges')->where('name', 'Oro · Referente de la comunidad')->update([
            'name' => 'Faro de la comunidad',
            'description' => 'Tu constancia orienta a quienes llegan después. Esta insignia distingue a quienes convierten su experiencia en conocimiento compartido.',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('badges')->where('name', 'La chispa inicial')->update([
            'name' => 'Bronce · Primeros pasos',
            'description' => 'Reconoce tus primeros aportes y tu decisión de entrar en la conversación de Red404.',
        ]);

        DB::table('badges')->where('name', 'Tejedor de ideas')->update([
            'name' => 'Plata · Participación destacada',
            'description' => 'Tu participación aporta valor a la comunidad y ayuda a mantener vivas las conversaciones.',
        ]);

        DB::table('badges')->where('name', 'Faro de la comunidad')->update([
            'name' => 'Oro · Referente de la comunidad',
            'description' => 'Tu constancia te convierte en un referente y deja una huella duradera en Red404.',
        ]);
    }
};

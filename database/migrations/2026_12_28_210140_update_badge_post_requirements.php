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
        DB::table('badges')->where('name', 'La chispa inicial')->update([
            'rule_value' => 3,
            'description' => 'Toda comunidad comienza con una voz. Se otorga al publicar 3 posts y dar el primer paso para abrir la conversación en Red404.',
        ]);

        DB::table('badges')->where('name', 'Tejedor de ideas')->update([
            'rule_value' => 10,
            'description' => 'Tus palabras ya conectan preguntas, experiencias y respuestas. Se otorga al publicar 10 posts que aporten valor a la conversación.',
        ]);

        DB::table('badges')->where('name', 'Faro de la comunidad')->update([
            'rule_value' => 25,
            'description' => 'Tu constancia orienta a quienes llegan después. Se otorga al publicar 25 posts y convertir tu experiencia en conocimiento compartido.',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('badges')->where('name', 'La chispa inicial')->update([
            'rule_value' => 1,
            'description' => 'Toda comunidad comienza con una voz. Se otorga al publicar 1 post y dar el primer paso para abrir la conversación en Red404.',
        ]);

        DB::table('badges')->where('name', 'Tejedor de ideas')->update([
            'rule_value' => 2,
            'description' => 'Tus palabras ya conectan preguntas, experiencias y respuestas. Se otorga al publicar 2 posts que aporten valor a la conversación.',
        ]);

        DB::table('badges')->where('name', 'Faro de la comunidad')->update([
            'rule_value' => 3,
            'description' => 'Tu constancia orienta a quienes llegan después. Se otorga al publicar 3 posts y convertir tu experiencia en conocimiento compartido.',
        ]);
    }
};

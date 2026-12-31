<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    /**
     * Actualiza de mayor a menor para liberar cada valor antes de reasignarlo,
     * porque el índice único (family_id, rule_value) se comprueba fila por fila.
     */
    public function up(): void
    {
        DB::table('badges')->where('name', 'Faro de la comunidad')->update([
            'rule_value' => 100,
            'description' => 'Tu constancia orienta a quienes llegan después. Se otorga al publicar 100 posts y convertir tu experiencia en conocimiento compartido.',
        ]);

        DB::table('badges')->where('name', 'Tejedor de ideas')->update([
            'rule_value' => 50,
            'description' => 'Tus palabras ya conectan preguntas, experiencias y respuestas. Se otorga al publicar 50 posts que aporten valor a la conversación.',
        ]);

        DB::table('badges')->where('name', 'La chispa inicial')->update([
            'rule_value' => 10,
            'description' => 'Toda comunidad comienza con una voz. Se otorga al publicar 10 posts y dar el primer paso para abrir la conversación en Red404.',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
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
};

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
            'description' => 'Toda comunidad comienza con una voz. Se otorga al publicar 1 post y dar el primer paso para abrir la conversación en Red404.',
        ]);

        DB::table('badges')->where('name', 'Tejedor de ideas')->update([
            'description' => 'Tus palabras ya conectan preguntas, experiencias y respuestas. Se otorga al publicar 2 posts que aporten valor a la conversación.',
        ]);

        DB::table('badges')->where('name', 'Faro de la comunidad')->update([
            'description' => 'Tu constancia orienta a quienes llegan después. Se otorga al publicar 3 posts y convertir tu experiencia en conocimiento compartido.',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('badges')->where('name', 'La chispa inicial')->update([
            'description' => 'Toda comunidad comienza con una voz. Esta insignia reconoce el momento en que decidiste abrir la conversación y aportar a Red404.',
        ]);

        DB::table('badges')->where('name', 'Tejedor de ideas')->update([
            'description' => 'Tus palabras ya conectan preguntas, experiencias y respuestas. Esta insignia celebra la huella que dejas en la conversación.',
        ]);

        DB::table('badges')->where('name', 'Faro de la comunidad')->update([
            'description' => 'Tu constancia orienta a quienes llegan después. Esta insignia distingue a quienes convierten su experiencia en conocimiento compartido.',
        ]);
    }
};

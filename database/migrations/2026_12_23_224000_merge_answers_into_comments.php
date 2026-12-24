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
        if (! DB::getSchemaBuilder()->hasTable('answers') || ! DB::getSchemaBuilder()->hasTable('comments')) {
            return;
        }

        $acceptedAnswerIds = DB::table('accepted_solutions')->pluck('answer_id')->map(fn (mixed $id): int => (int) $id)->all();
        $merge = [];

        foreach (DB::table('answers')->orderBy('id')->get() as $answer) {
            $answerId = (int) $answer->id;
            $merge[$answerId] = DB::table('comments')->insertGetId([
                'post_id' => $answer->post_id,
                'answer_id' => null,
                'parent_id' => null,
                'author_id' => $answer->author_id,
                'body' => mb_substr((string) $answer->body_text, 0, 1000),
                'is_answer' => in_array($answerId, $acceptedAnswerIds, true),
                'edited_at' => $answer->edited_at,
                'hidden_at' => $answer->hidden_at,
                'created_at' => $answer->created_at,
                'updated_at' => $answer->updated_at,
                'deleted_at' => $answer->deleted_at,
            ]);
        }

        foreach ($merge as $answerId => $commentId) {
            DB::table('comments')
                ->where('answer_id', $answerId)
                ->whereNull('parent_id')
                ->update(['parent_id' => $commentId]);
        }

        DB::table('comments')->whereNotNull('answer_id')->update(['answer_id' => null]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Merging legacy answers into comments is intentionally irreversible.
    }
};

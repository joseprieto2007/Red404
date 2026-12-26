<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('badges', function (Blueprint $table): void {
            $table->json('rule_values')->nullable()->after('rule_value');
        });

        DB::table('badges')->where('rule_type', 'role')->whereNotNull('rule_value')->eachById(function (object $badge): void {
            DB::table('badges')->where('id', $badge->id)->update(['rule_values' => json_encode([$badge->rule_value])]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('badges', function (Blueprint $table): void {
            $table->dropColumn('rule_values');
        });
    }
};

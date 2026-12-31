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
        DB::table('badges')->where('name', 'Usuario Precursor')->update([
            'rule_type' => 'account_number',
            'rule_value' => 20,
            'rule_values' => null,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('badges')->where('name', 'Usuario Precursor')->update([
            'rule_type' => 'manual',
            'rule_value' => null,
            'rule_values' => null,
        ]);
    }
};

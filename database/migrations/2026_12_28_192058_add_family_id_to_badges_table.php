<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('badges', function (Blueprint $table): void {
            $table->foreignId('family_id')->nullable()->after('is_permanent')->constrained('badge_families')->nullOnDelete();
            $table->unique(['family_id', 'rule_value']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('badges', function (Blueprint $table): void {
            $table->dropUnique(['family_id', 'rule_value']);
            $table->dropConstrainedForeignId('family_id');
        });
    }
};

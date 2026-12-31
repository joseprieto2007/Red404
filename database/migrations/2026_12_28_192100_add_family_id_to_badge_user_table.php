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
        Schema::table('badge_user', function (Blueprint $table): void {
            $table->foreignId('family_id')->nullable()->after('badge_id')->constrained('badge_families')->nullOnDelete();
            $table->unique(['family_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('badge_user', function (Blueprint $table): void {
            $table->dropUnique(['family_id', 'user_id']);
            $table->dropConstrainedForeignId('family_id');
        });
    }
};

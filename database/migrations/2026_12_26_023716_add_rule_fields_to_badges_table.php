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
            $table->string('rule_type', 30)->default('manual')->after('is_active');
            $table->string('rule_value', 80)->nullable()->after('rule_type');
            $table->index(['rule_type', 'rule_value']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('badges', function (Blueprint $table): void {
            $table->dropIndex(['rule_type', 'rule_value']);
            $table->dropColumn(['rule_type', 'rule_value']);
        });
    }
};

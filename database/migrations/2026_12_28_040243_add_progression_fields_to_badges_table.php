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
            $table->string('level_group', 36)->nullable()->after('rule_values');
            $table->unsignedSmallInteger('level')->nullable()->after('level_group');
            $table->string('metric', 30)->nullable()->after('level');
            $table->unsignedInteger('threshold')->nullable()->after('metric');
            $table->text('legend')->nullable()->after('threshold');
            $table->index(['level_group', 'level']);
            $table->index(['rule_type', 'metric', 'threshold']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('badges', function (Blueprint $table): void {
            $table->dropIndex(['level_group', 'level']);
            $table->dropIndex(['rule_type', 'metric', 'threshold']);
            $table->dropColumn(['level_group', 'level', 'metric', 'threshold', 'legend']);
        });
    }
};

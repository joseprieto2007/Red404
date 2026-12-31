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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 40)->nullable()->unique();
            $table->string('role', 20)->default('user')->index();
            $table->text('bio')->nullable();
            $table->string('github_url')->nullable();
            $table->string('website_url')->nullable();
            $table->string('avatar_path')->nullable();
            $table->timestamp('disabled_at')->nullable()->index();
            $table->timestamp('suspended_until')->nullable();
        });

        DB::table('users')->select('id')->chunkById(500, function ($users): void {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->update(['username' => "legacy-{$user->id}"]);
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 40)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropIndex(['role']);
            $table->dropIndex(['disabled_at']);
            $table->dropColumn(['username', 'role', 'bio', 'github_url', 'website_url', 'avatar_path', 'disabled_at', 'suspended_until']);
        });
    }
};

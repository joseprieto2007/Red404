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
        Schema::table('roles', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->default(0)->after('name');
        });

        DB::table('roles')->where('name', 'user')->update(['sort_order' => 0]);
        DB::table('roles')->where('name', 'moderator')->update(['sort_order' => 1]);
        DB::table('roles')->where('name', 'administrator')->update(['sort_order' => 2]);
        DB::table('roles')->whereNotIn('name', ['user', 'moderator', 'administrator'])
            ->update(['sort_order' => DB::raw('id + 2')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropColumn('sort_order');
        });
    }
};

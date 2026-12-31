<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('username', 'admin')
            ->update([
                'username' => 'joseprieto',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('users')
            ->where('username', 'joseprieto')
            ->update([
                'username' => 'admin',
                'updated_at' => now(),
            ]);
    }
};

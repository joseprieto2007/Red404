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
        Schema::create('role_colors', function (Blueprint $table): void {
            $table->id();
            $table->string('role', 30)->unique();
            $table->string('color', 7);
            $table->timestamps();
        });

        DB::table('role_colors')->insert([
            ['role' => 'user', 'color' => '#59636e', 'created_at' => now(), 'updated_at' => now()],
            ['role' => 'moderator', 'color' => '#0757b5', 'created_at' => now(), 'updated_at' => now()],
            ['role' => 'administrator', 'color' => '#0757b5', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_colors');
    }
};

<?php

namespace Database\Seeders;

use App\Actions\EvaluateBadgeConditions;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InitialAdministratorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = env('INITIAL_ADMIN_EMAIL');
        $password = env('INITIAL_ADMIN_PASSWORD');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            return;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => env('INITIAL_ADMIN_NAME', 'Administrador inicial'),
            'username' => env('INITIAL_ADMIN_USERNAME', 'admin'),
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'role' => User::ROLE_ADMINISTRATOR,
        ])->save();
        $user->syncRoles([User::ROLE_ADMINISTRATOR]);
        app(EvaluateBadgeConditions::class)->forUser($user->fresh(), ['account_number']);
    }
}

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
        $email = config('app.initial_administrator.email');
        $password = config('app.initial_administrator.password');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            return;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => config('app.initial_administrator.name'),
            'username' => config('app.initial_administrator.username'),
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'role' => User::ROLE_ADMINISTRATOR,
        ])->save();
        $user->syncRoles([User::ROLE_ADMINISTRATOR]);
        app(EvaluateBadgeConditions::class)->forUser($user->fresh(), ['account_number']);
    }
}

<?php

namespace App\Console\Commands;

use App\Actions\EvaluateBadgeConditions;
use App\Actions\SyncRoleBadges;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

#[Signature('user:create-admin {username : Nombre de usuario de la cuenta} {--name= : Nombre visible} {--email= : Correo electrónico} {--password= : Contraseña}')]
#[Description('Crea una cuenta de administrador verificada')]
class CreateAdministratorCommand extends Command
{
    public function handle(SyncRoleBadges $syncRoleBadges, EvaluateBadgeConditions $badgeConditions): int
    {
        $username = Str::lower((string) $this->argument('username'));
        $name = (string) ($this->option('name') ?? $this->ask('Nombre visible', $username));
        $email = Str::lower((string) ($this->option('email') ?? $this->ask('Correo electrónico')));
        $passwordOption = $this->option('password');
        $password = is_string($passwordOption) && $passwordOption !== ''
            ? $passwordOption
            : (string) $this->secret('Contraseña');

        $validator = Validator::make([
            'username' => $username,
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'username' => ['required', 'string', 'min:3', 'max:12', 'regex:/\A[a-z0-9][a-z0-9_-]*\z/', 'not_regex:/\Alegacy-/', 'unique:users'],
            'name' => ['required', 'string', 'max:22'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:10', 'max:64', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
        ]);
        $user->forceFill([
            'role' => User::ROLE_ADMINISTRATOR,
            'email_verified_at' => now(),
        ])->save();
        $user->syncRoles([User::ROLE_ADMINISTRATOR]);
        $syncRoleBadges->forUser($user->fresh());
        $badgeConditions->forUser($user->fresh(), ['account_number']);

        $this->info("El administrador {$user->username} fue creado.");

        return self::SUCCESS;
    }
}

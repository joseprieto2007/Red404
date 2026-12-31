<?php

namespace App\Console\Commands;

use App\Actions\SyncRoleBadges;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:make-admin {username : Nombre de usuario de la cuenta}')]
#[Description('Convierte una cuenta en administrador')]
class MakeUserAdministratorCommand extends Command
{
    public function handle(SyncRoleBadges $syncRoleBadges): int
    {
        $user = User::query()
            ->where('username', $this->argument('username'))
            ->first();

        if ($user === null) {
            $this->error('No se encontró ningún usuario con ese nombre.');

            return self::FAILURE;
        }

        $user->forceFill(['role' => User::ROLE_ADMINISTRATOR])->save();
        $user->syncRoles([User::ROLE_ADMINISTRATOR]);
        $syncRoleBadges->forUser($user);

        $this->info("{$user->username} ahora es administrador.");

        return self::SUCCESS;
    }
}

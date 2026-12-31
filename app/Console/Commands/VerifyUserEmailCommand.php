<?php

namespace App\Console\Commands;

use App\Actions\SyncRoleBadges;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('user:verify-email {username : Nombre de usuario de la cuenta}')]
#[Description('Marca el correo de una cuenta como verificado')]
class VerifyUserEmailCommand extends Command
{
    public function handle(SyncRoleBadges $syncRoleBadges): int
    {
        $user = User::query()
            ->where('username', Str::lower((string) $this->argument('username')))
            ->first();

        if ($user === null) {
            $this->error('No se encontró ningún usuario con ese nombre.');

            return self::FAILURE;
        }

        if ($user->hasVerifiedEmail()) {
            $this->info("El correo de {$user->username} ya estaba verificado.");

            return self::SUCCESS;
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        $syncRoleBadges->forUser($user->fresh());

        $this->info("El correo de {$user->username} fue verificado.");

        return self::SUCCESS;
    }
}

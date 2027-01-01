<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductionAccountCleanupSeeder extends Seeder
{
    private const ADMIN_EMAIL = 'alejandroprietosal@gmail.com';

    private const ADMIN_USERNAME = 'joseprieto';

    public function run(): void
    {
        if (config('app.env') !== 'production') {
            throw new RuntimeException('Este seeder solo se puede ejecutar en producción.');
        }

        if (config('app.initial_administrator.email') !== self::ADMIN_EMAIL
            || config('app.initial_administrator.username') !== self::ADMIN_USERNAME) {
            throw new RuntimeException('La cuenta administradora configurada no coincide con la cuenta autorizada.');
        }

        $password = config('app.initial_administrator.password');
        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Falta la contraseña temporal de la cuenta administradora.');
        }

        $administrator = User::query()->where('email', self::ADMIN_EMAIL)->first();
        $system = User::query()->where('username', User::SYSTEM_USERNAME)->first();

        if (! $administrator || ! $system || $administrator->is($system)) {
            throw new RuntimeException('No se encontraron las dos cuentas que deben conservarse.');
        }

        if (! in_array($administrator->username, ['admin', self::ADMIN_USERNAME], true)) {
            throw new RuntimeException('El nombre de usuario actual de la cuenta administradora no es el esperado.');
        }

        $deletedCount = DB::transaction(function (): int {
            app(InitialAdministratorSeeder::class)->run();

            $administrator = User::query()->where('email', self::ADMIN_EMAIL)->lockForUpdate()->firstOrFail();
            $system = User::query()->where('username', User::SYSTEM_USERNAME)->lockForUpdate()->firstOrFail();

            if ($administrator->username !== self::ADMIN_USERNAME || $administrator->is($system)) {
                throw new RuntimeException('No fue posible verificar las cuentas que deben conservarse.');
            }

            $deletedCount = 0;

            User::query()
                ->whereNotIn('id', [$administrator->id, $system->id])
                ->chunkById(100, function (Collection $users) use (&$deletedCount): void {
                    foreach ($users as $user) {
                        $user->notifications()->delete();
                        DB::table('sessions')->where('user_id', $user->id)->delete();
                        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                        DB::table('reports')->where('reporter_id', $user->id)->update(['detail' => null]);
                        $user->deleteOrFail();
                        $deletedCount++;
                    }
                });

            return $deletedCount;
        });

        $this->command?->info("Consolidación completa: se eliminaron {$deletedCount} cuentas y se conservaron joseprieto y red404 con su contenido.");
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('system:setup {--fresh : Recrea la base de datos desde cero antes de ejecutar los seeders}')]
#[Description('Inicializa el sistema ejecutando migraciones y seeders')]
class SetupSystemCommand extends Command
{
    public function handle(): int
    {
        if ($this->option('fresh')) {
            $this->call('migrate:fresh', ['--force' => true]);
        } else {
            $this->call('migrate', ['--force' => true]);
        }

        $this->call('db:seed', ['--force' => true]);

        $this->info('Sistema inicializado correctamente.');

        return self::SUCCESS;
    }
}

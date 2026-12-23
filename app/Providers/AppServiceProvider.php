<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAccountEmails();
    }

    private function configureAccountEmails(): void
    {
        VerifyEmail::toMailUsing(fn (object $recipient, string $url): MailMessage => (new MailMessage)
            ->subject('Verifica tu correo en Red404')
            ->view(['mail.account-link', 'mail.account-link-text'], [
                'messageText' => 'Abre este enlace para verificar tu correo y participar en Red404.',
                'actionLabel' => 'Verificar correo',
                'url' => $url,
            ]));

        ResetPassword::toMailUsing(fn (object $recipient, string $url): MailMessage => (new MailMessage)
            ->subject('Restablece tu contraseña en Red404')
            ->view(['mail.account-link', 'mail.account-link-text'], [
                'messageText' => 'Recibimos una solicitud para restablecer la contraseña de tu cuenta en Red404.',
                'actionLabel' => 'Restablecer contraseña',
                'url' => $url,
            ]));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : Password::min(12),
        );
    }
}

<?php

namespace App\Providers;

use App\Actions\ForumNotifications;
use App\Actions\ModerateContent;
use App\Models\Appeal;
use App\Models\Post;
use App\Models\User;
use App\Support\BinaryFooter;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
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
        Blade::directive('binaryMatrix', BinaryFooter::compile(...));
        Paginator::defaultView('pagination.red404');

        View::composer(['account.edit', 'users.show', 'notifications.index', 'components.layout'], function (\Illuminate\View\View $view): void {
            $user = request()->user();
            if (! $user) {
                $view->with('unreadNotifications', 0);

                return;
            }
            $attributes = request()->attributes;
            $key = 'unreadNotifications.'.$user->id;
            if (! $attributes->has($key)) {
                $attributes->set($key, app(ForumNotifications::class)->visible($user)->whereNull('read_at')->count());
            }
            $view->with('unreadNotifications', $attributes->get($key));
        });

        View::composer('components.admin-layout', function (\Illuminate\View\View $view): void {
            $user = request()->user();
            if (! $user || ! $user->can('moderate', User::class)) {
                $view->with('adminNavCounts', []);

                return;
            }

            $attributes = request()->attributes;
            $key = 'adminNavCounts.'.$user->id;
            if (! $attributes->has($key)) {
                $seenAt = request()->session()->get('admin.history_seen_at.'.$user->id);
                $attributes->set($key, [
                    'reports' => app(ModerateContent::class)->reportsFor($user)->count(),
                    'posts' => Post::withTrashed()->count(),
                    'users' => User::query()
                        ->when(! $user->isAdministrator(), fn ($users) => $users->where('role', User::ROLE_USER))
                        ->count(),
                    'appeals' => Appeal::query()->count(),
                    'history' => $seenAt === null
                        ? 0
                        : DB::table('moderation_actions')->where('created_at', '>', $seenAt)->count(),
                ]);
            }

            $view->with('adminNavCounts', $attributes->get($key));
        });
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

        ResetPassword::toMailUsing(fn (User $recipient, string $token): MailMessage => (new MailMessage)
            ->subject('Restablece tu contraseña en Red404')
            ->view(['mail.account-link', 'mail.account-link-text'], [
                'messageText' => 'Recibimos una solicitud para restablecer la contraseña de tu cuenta en Red404.',
                'actionLabel' => 'Restablecer contraseña',
                'url' => route('password.reset', ['token' => $token, 'email' => $recipient->getEmailForPasswordReset()]),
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

        Password::defaults(function (): Password {
            $password = Password::min(12)->rules([
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                        $fail('La contraseña supera el tamaño permitido o contiene un carácter nulo.');
                    }
                },
            ]);

            return app()->isProduction()
                ? $password->mixedCase()->letters()->numbers()->symbols()->uncompromised()
                : $password;
        });
    }
}

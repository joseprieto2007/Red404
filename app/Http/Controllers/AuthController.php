<?php

namespace App\Http\Controllers;

use App\Actions\AwardFoundingBadge;
use App\Http\Requests\RegisterRequest;
use App\Models\Appeal;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, AwardFoundingBadge $foundingBadge): RedirectResponse
    {
        $user = User::create($request->validated());
        $foundingBadge->forUser($user);
        Auth::login($user);
        $request->session()->regenerate();
        rescue(fn () => event(new Registered($user)));

        return redirect()->route('verification.notice');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string']]);
        $credentials['email'] = Str::lower($credentials['email']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $request->session()->regenerate();

        $user = $request->user();
        if ($user?->disabled_at !== null || $user?->suspended_until?->isFuture()) {
            $status = $user->disabled_at !== null ? 'disabled' : 'suspended';
            $action = DB::table('moderation_actions')
                ->where('target_type', 'user')
                ->where('target_id', $user->id)
                ->where('action', $status === 'disabled' ? 'disable' : 'suspend')
                ->latest('created_at')
                ->first();
            $appeal = Appeal::query()->where('user_id', $user->id)->latest('id')->first();

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $request->session()->put([
                'account_status' => $status,
                'account_status_user_id' => $user->id,
                'account_status_until' => $user->suspended_until?->format('d/m/Y H:i'),
                'account_status_reason' => $action?->reason,
                'account_appeal_status' => $appeal?->status,
                'account_appeal_resolution' => $appeal?->resolution,
            ]);

            return redirect()->route('account.status');
        }

        return redirect()->intended(route('home'));
    }

    public function status(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('account_status')) {
            return redirect()->route('login');
        }

        return view('auth.account-status', [
            'status' => $request->session()->get('account_status'),
            'until' => $request->session()->get('account_status_until'),
            'reason' => $request->session()->get('account_status_reason'),
            'appeal' => Appeal::query()
                ->where('user_id', $request->session()->get('account_status_user_id'))
                ->latest('id')
                ->first(),
            'appealStatus' => $request->session()->get('appeal_status'),
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->intended(route('home'))->with('status', 'Tu correo se ha verificado.');
    }

    public function resend(Request $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'Si tu correo está pendiente, recibirás otro enlace de verificación.');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $input = $request->validate(['email' => ['required', 'email', 'max:255']]);
        rescue(fn () => Password::sendResetLink(['email' => Str::lower($input['email']), 'disabled_at' => null]));

        return back()->with('status', 'Si existe una cuenta habilitada con ese correo, recibirás un enlace.');
    }

    public function reset(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:64', 'confirmed', PasswordRule::defaults()],
            'password_confirmation' => ['required', 'string'],
        ]);
        $input['email'] = Str::lower($input['email']);
        $input['disabled_at'] = null;

        $status = Password::reset($input, function (User $user, string $password): void {
            DB::transaction(function () use ($user, $password): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            });
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }

        return redirect()->route('login')->with('status', 'Tu contraseña se ha restablecido.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $request->session()->passwordConfirmed();

        return redirect()->intended(route('account.edit'));
    }
}

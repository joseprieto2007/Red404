<?php

namespace App\Http\Controllers;

use App\Actions\ProtectAdministrators;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $sessions = config('session.driver') === 'database'
            ? DB::table('sessions')->where('user_id', $user->id)->latest('last_activity')->get()
            : collect();

        return view('account.edit', ['user' => $user, 'sessions' => $sessions, 'currentSession' => $request->session()->getId()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'bio', 'github_url', 'website_url']));
        $previousAvatar = $user->avatar_path;

        if ($avatar = $request->file('avatar')) {
            $path = $avatar->store('avatars', 'local');
            abort_if($path === false, 503, 'No se pudo guardar el avatar.');
            $user->avatar_path = $path;
        }

        $user->save();

        if ($previousAvatar && $previousAvatar !== $user->avatar_path) {
            Storage::disk('local')->delete($previousAvatar);
        }

        return back()->with('status', 'Tu perfil se ha actualizado.');
    }

    public function email(Request $request, ProtectAdministrators $guard): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'current_password']]);
        $request->merge(['email' => Str::lower($request->string('email')->toString())]);
        $user = $request->user();
        $input = $request->validate(['email' => [Rule::unique('users')->ignore($user)]]);

        if ($user->email !== $input['email']) {
            $guard->apply($user, function (User $locked) use ($input): void {
                DB::table('password_reset_tokens')->where('email', $locked->email)->delete();
                $locked->forceFill(['email' => $input['email'], 'email_verified_at' => null])->save();
            });
            $user->refresh()->sendEmailVerificationNotification();

            return redirect()->route('verification.notice');
        }

        return back();
    }

    public function password(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'max:64', 'confirmed', Password::defaults()],
        ]);
        $user = $request->user();
        $user->forceFill(['password' => $input['password'], 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();

        return back()->with('status', 'Tu contraseña se ha actualizado.');
    }

    public function endOtherSessions(Request $request): RedirectResponse
    {
        $input = $request->validate(['password' => ['required', 'current_password']]);
        Auth::logoutOtherDevices($input['password']);
        $user = $request->user();
        $user->setRememberToken(Str::random(60));
        $user->save();

        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }

        return back()->with('status', 'Se han cerrado las otras sesiones.');
    }

    public function destroy(Request $request, ProtectAdministrators $guard): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $user = $request->user();
        $guard->apply($user, function (User $locked): void {
            $locked->notifications()->delete();
            DB::table('sessions')->where('user_id', $locked->id)->delete();
            DB::table('password_reset_tokens')->where('email', $locked->email)->delete();
            DB::table('reports')->where('reporter_id', $locked->id)->update(['detail' => null]);
            $locked->delete();
        });

        if ($user->avatar_path) {
            Storage::disk('local')->delete($user->avatar_path);
        }

        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Tu cuenta se ha eliminado.');
    }
}

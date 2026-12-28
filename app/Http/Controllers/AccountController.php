<?php

namespace App\Http\Controllers;

use App\Actions\ProtectAdministrators;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\AvatarThumbnail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class AccountController extends Controller
{
    public function edit(Request $request, string $section = 'perfil'): View
    {
        $user = $request->user();
        $sessions = $section === 'sesiones' && config('session.driver') === 'database'
            ? DB::table('sessions')->where('user_id', $user->id)->latest('last_activity')->get(['id', 'ip_address', 'last_activity'])
            : collect();
        $items = match ($section) {
            'me-gusta' => Post::visible()
                ->whereHas('likes', fn ($users) => $users->whereKey($user->id))
                ->forListing()
                ->latest()->orderByDesc('id')->paginate(20)->withQueryString(),
            'comentarios' => Comment::visible()
                ->where('author_id', $user->id)
                ->with(['post' => fn ($post) => $post->select(['id', 'title'])])
                ->latest()->orderByDesc('id')->paginate(15)->withQueryString(),
            'siguiendo' => $user->following()->with('roles')->withCount('followers')->orderBy('username')->paginate(20)->withQueryString(),
            'seguidores' => $user->followers()->with('roles')->withCount('followers')->orderBy('username')->paginate(20)->withQueryString(),
            default => collect(),
        };

        return view('account.edit', [
            'section' => $section,
            'user' => $user,
            'sessions' => $sessions,
            'currentSession' => $request->session()->getId(),
            'items' => $items,
        ]);
    }

    public function avatar(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2000,max_height=2000'],
        ]);

        $user = $request->user();
        $path = $request->file('avatar')?->store('avatars', 'local');
        abort_if($path === false || $path === null, 503, 'No se pudo guardar el avatar.');

        try {
            $previousAvatar = DB::transaction(function () use ($user, $path): ?string {
                $locked = User::lockForUpdate()->findOrFail($user->id);
                $original = $locked->avatar_path;
                $locked->avatar_path = $path;
                $locked->save();

                return $original;
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        if ($previousAvatar !== null) {
            Storage::disk('local')->delete([$previousAvatar, AvatarThumbnail::path($previousAvatar)]);
        }

        if ($request->expectsJson()) {
            $user->avatar_path = $path;

            return response()->json([
                'url' => $user->avatarUrl(),
            ]);
        }

        return back()->with('status', 'Tu foto de perfil se ha actualizado.');
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $path = $request->file('avatar')?->store('avatars', 'local');
        abort_if($path === false, 503, 'No se pudo guardar el avatar.');

        try {
            $previousAvatar = DB::transaction(function () use ($user, $request, $path): ?string {
                $locked = User::lockForUpdate()->findOrFail($user->id);
                $original = $locked->avatar_path;
                $locked->fill($request->safe()->only(['name', 'bio', 'github_url', 'website_url']));
                if ($path !== null) {
                    $locked->avatar_path = $path;
                }
                $locked->save();

                return $original;
            }, 3);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        if ($path !== null && $previousAvatar !== null) {
            Storage::disk('local')->delete([$previousAvatar, AvatarThumbnail::path($previousAvatar)]);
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
            $user->refresh();
            rescue(fn () => $user->sendEmailVerificationNotification());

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
        $avatar = null;
        $guard->apply($user, function (User $locked) use (&$avatar): void {
            $avatar = $locked->avatar_path;
            $locked->notifications()->delete();
            DB::table('sessions')->where('user_id', $locked->id)->delete();
            DB::table('password_reset_tokens')->where('email', $locked->email)->delete();
            DB::table('reports')->where('reporter_id', $locked->id)->update(['detail' => null]);
            $locked->delete();
        });

        if ($avatar !== null) {
            Storage::disk('local')->delete([$avatar, AvatarThumbnail::path($avatar)]);
        }

        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Tu cuenta se ha eliminado.');
    }
}

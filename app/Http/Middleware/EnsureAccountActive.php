<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        abort_unless($request->user()?->isActive(), 403, 'Tu cuenta no puede participar en este momento.');
        if ($permission !== null) {
            abort_unless($request->user()->isAdministrator() || $request->user()->mayParticipate($permission), 403, 'Tu cuenta no dispone de este permiso de participación.');
        }

        return $next($request);
    }
}

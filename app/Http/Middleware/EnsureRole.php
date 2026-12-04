<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penegakan peran di server (docs/21 §Otorisasi): `role:admin`, `role:curator,admin`. Menu yang
 * disembunyikan di antarmuka bukan pengganti middleware ini.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless($request->user()?->hasRole(...$roles), 403);

        return $next($request);
    }
}

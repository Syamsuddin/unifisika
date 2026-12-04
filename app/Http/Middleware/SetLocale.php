<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Locale dari `users.locale` (pengguna masuk) atau sesi (pengunjung); rute tetap sama
 * untuk kedua locale (docs/08).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?? $request->session()->get('locale');

        App::setLocale(in_array($locale, User::LOCALES, true) ? $locale : config('app.locale'));

        return $next($request);
    }
}

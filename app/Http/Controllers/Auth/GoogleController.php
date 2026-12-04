<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

class GoogleController extends Controller
{
    public function redirect(): SymfonyRedirect
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, AccountService $accounts): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
            $user = $accounts->resolveSocialUser('google', (string) $google->getId(), $google->getEmail(), $google->getName(), App::getLocale());
        } catch (Throwable $e) {
            Log::error('google_login_failed', ['driver' => 'google', 'code' => $e->getCode(), 'error' => $e->getMessage()]);

            return redirect()->route('login')->withErrors(['email' => __('auth.google_failed')]);
        }
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('profile.edit'));
    }
}

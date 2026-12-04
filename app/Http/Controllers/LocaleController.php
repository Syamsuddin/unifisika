<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocaleRequest;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    public function store(LocaleRequest $request, AccountService $accounts): RedirectResponse
    {
        $locale = $request->string('locale')->toString();
        $request->session()->put('locale', $locale);
        if ($request->user()) {
            $accounts->updateLocale($request->user(), $locale);
        }

        return back();
    }
}

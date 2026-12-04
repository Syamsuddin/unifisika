<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('Account/Profile', [
            'profile' => $request->user()->only('name', 'email', 'locale'),
        ]);
    }

    public function update(ProfileUpdateRequest $request, AccountService $accounts): RedirectResponse
    {
        $accounts->updateProfile($request->user(), $request->string('name'), $request->string('locale'));
        $request->session()->put('locale', $request->string('locale')->toString());

        return back()->with('success', __('auth.profile_saved'));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRoleRequest;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::query()
            ->when($request->string('cari')->trim()->value(), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->orderBy('name')->paginate(25)->withQueryString()
            ->through(fn (User $u) => $u->only(['id', 'name', 'email', 'role']) + [
                'verified' => $u->hasVerifiedEmail(), 'is_self' => $u->is($request->user()),
            ]);

        return Inertia::render('Admin/Users', ['users' => $users, 'filters' => ['cari' => $request->string('cari')->value()]]);
    }

    public function updateRole(UserRoleRequest $request, User $user, AccountService $accounts): RedirectResponse
    {
        $accounts->changeRole($user, $request->string('role')->value(), $request->user());

        return back()->with('success', __('admin.role_changed'));
    }
}

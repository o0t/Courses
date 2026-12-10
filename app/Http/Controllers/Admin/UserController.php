<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $users = User::with('roles')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('email', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $roles = Role::orderBy('name')->pluck('name');

        return view('admin.users', compact('users', 'roles', 'search'));
    }

    /**
     * Give the user exactly one role.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate(['role' => ['required', Rule::exists('roles', 'name')]]);

        if ($user->is(Auth::user()) && $validated['role'] !== 'admin') {
            toast(__('You cannot remove your own admin role.'), 'error');

            return back();
        }

        $user->syncRoles([$validated['role']]);

        toast(__('Role updated'), 'success');

        return back();
    }
}

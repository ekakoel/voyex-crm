<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\EmployeeAccountActivation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Throwable;

class UserController extends Controller
{
    public function index(): View
    {
        $query = User::query()
            ->with('roles:id,name')
            ->withoutSuperAdmin();

        $query->when(request('search'), function ($q) {
            $keyword = trim((string) request('search'));
            if ($keyword === '' || mb_strlen($keyword) < 3) {
                return;
            }
            $q->where(function ($sub) use ($keyword) {
                $sub->where('name', 'like', '%'.$keyword.'%')
                    ->orWhere('email', 'like', '%'.$keyword.'%');
            });
        });

        $query->when(request('role'), function ($q) {
            $role = trim((string) request('role'));
            if ($role === '') {
                return;
            }
            $q->whereHas('roles', fn ($roles) => $roles->where('name', $role));
        });

        $perPage = (int) request('per_page', 10);
        $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 10;

        $newlyAddedId = filter_var(request('newly_added'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $usersQuery = $query;
        if ($newlyAddedId) {
            $usersQuery->orderByRaw('CASE WHEN users.id = ? THEN 0 ELSE 1 END', [$newlyAddedId]);
        }

        $users = $usersQuery
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $roles = Role::query()
            ->where('name', '!=', 'Super Admin')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('modules.users.index', compact('users', 'roles', 'newlyAddedId'));
    }

    public function create(): View
    {
        $roles = Role::query()
            ->where('name', '!=', 'Super Admin')
            ->orderBy('name')
            ->pluck('name');

        return view('modules.users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name'), Rule::notIn(['Super Admin'])],
        ]);

        try {
            $user = DB::transaction(function () use ($validated): User {
                $user = User::query()->create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => 'password',
                ]);

                $user->syncRoles($validated['roles']);

                return $user;
            });
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', ui_phrase('Employee could not be created. Please try again.'));
        }

        try {
            $token = Password::broker()->createToken($user);
            $user->notify(new EmployeeAccountActivation($token));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('users.index', ['newly_added' => $user->id])
                ->with('success', ui_phrase('Employee created successfully.'))
                ->with('warning', ui_phrase('The employee account was created, but the activation email could not be sent.'));
        }

        return redirect()
            ->route('users.index', ['newly_added' => $user->id])
            ->with('success', ui_phrase('Employee created successfully.'));
    }

    public function edit(User $user): View
    {
        if ($user->isSuperAdmin()) {
            abort(404);
        }

        $roles = Role::query()
            ->where('name', '!=', 'Super Admin')
            ->orderBy('name')
            ->pluck('name');
        $selectedRoles = $user->roles->pluck('name')->all();

        return view('modules.users.edit', compact('user', 'roles', 'selectedRoles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name'), Rule::notIn(['Super Admin'])],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);
        $user->syncRoles($validated['roles']);

        return redirect()
            ->route('users.index')
            ->with('success', ui_phrase('Employee updated successfully.'));
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            abort(404);
        }

        $isCurrentUser = auth()->id() === $user->id;

        if ($isCurrentUser) {
            return redirect()
                ->route('users.index')
                ->with('error', ui_phrase('You cannot delete your own account.'));
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', ui_phrase('Employee deleted successfully.'));
    }
}

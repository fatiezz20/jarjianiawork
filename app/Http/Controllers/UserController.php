<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(): View
    {
        $this->ensureCanManageUsers();

        $users = User::query()->orderBy('name')->get();
        $destinations = Destination::query()->orderBy('nom')->get();

        return view('settings.users.index', compact('destinations', 'users'));
    }

    public function create(): View
    {
        $this->ensureCanManageUsers();

        return view('settings.users.create', [
            'destinations' => Destination::query()->orderBy('nom')->get(),
            'user' => new User([
                'role' => 'manager',
                'is_active' => true,
                'permissions' => [],
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManageUsers();

        $validated = $this->rules($request);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['permissions'] = in_array($validated['role'], ['super', 'admin'], true)
            ? array_keys(User::MODULES)
            : ($validated['permissions'] ?? []);
        $validated['destination_ids'] = in_array($validated['role'], ['super', 'admin'], true)
            ? []
            : ($validated['destination_ids'] ?? []);

        User::create($validated);

        return redirect()
            ->route('settings.users.index')
            ->with('success', 'L’utilisateur a été ajouté.');
    }

    public function edit(User $user): View
    {
        $this->ensureCanManageUsers();
        $destinations = Destination::query()->orderBy('nom')->get();

        return view('settings.users.edit', compact('destinations', 'user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureCanManageUsers();

        $validated = $this->rules($request, $user);
        $validated['is_active'] = $request->boolean('is_active');

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $validated['permissions'] = in_array($validated['role'], ['super', 'admin'], true)
            ? array_keys(User::MODULES)
            : ($validated['permissions'] ?? []);
        $validated['destination_ids'] = in_array($validated['role'], ['super', 'admin'], true)
            ? []
            : ($validated['destination_ids'] ?? []);

        $user->update($validated);

        return redirect()
            ->route('settings.users.index')
            ->with('success', 'L’utilisateur a été modifié.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ensureCanManageUsers();
        abort_if(auth()->id() === $user->id, 422, 'Vous ne pouvez pas supprimer votre propre compte.');

        $user->delete();

        return redirect()
            ->route('settings.users.index')
            ->with('success', 'L’utilisateur a été supprimé.');
    }

    private function ensureCanManageUsers(): void
    {
        if (app()->environment('local', 'testing')) {
            return;
        }

        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request, ?User $user = null): array
    {
        $emailRule = Rule::unique('users', 'email');
        if ($user !== null) {
            $emailRule->ignore($user);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $emailRule],
            'password' => $user === null
                ? ['required', 'string', 'min:8', 'confirmed']
                : ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['required', Rule::in(array_keys(User::MODULES))],
            'destination_ids' => ['nullable', 'array'],
            'destination_ids.*' => ['required', 'uuid', Rule::exists('destinations', 'id')],
        ]);
    }
}

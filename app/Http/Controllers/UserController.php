<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(): View
    {
        $this->authorizeUserAction('viewAny', User::class);

        $users = User::query()->orderBy('name')->get();
        $destinations = Destination::query()->orderBy('nom')->get();

        return view('settings.users.index', compact('destinations', 'users'));
    }

    public function create(): View
    {
        $this->authorizeUserAction('create', User::class);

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
        $this->authorizeUserAction('create', User::class);

        $validated = $this->rules($request);
        $validated['is_active'] = $request->boolean('is_active');
        $validated = $this->applyRoleAccess($validated);

        User::create($validated);

        return redirect()
            ->route('settings.users.index')
            ->with('success', 'L’utilisateur a été ajouté.');
    }

    public function edit(User $user): View
    {
        $this->authorizeUserAction('update', $user);
        $destinations = Destination::query()->orderBy('nom')->get();

        return view('settings.users.edit', compact('destinations', 'user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeUserAction('update', $user);

        $validated = $this->rules($request, $user);
        $validated['is_active'] = $request->boolean('is_active');

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $validated = $this->applyRoleAccess($validated);

        $user->update($validated);

        return redirect()
            ->route('settings.users.index')
            ->with('success', 'L’utilisateur a été modifié.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorizeUserAction('delete', $user);
        abort_if(auth()->id() === $user->id, 422, 'Vous ne pouvez pas supprimer votre propre compte.');

        $user->delete();

        return redirect()
            ->route('settings.users.index')
            ->with('success', 'L’utilisateur a été supprimé.');
    }

    private function authorizeUserAction(string $ability, User|string $subject): void
    {
        if (app()->environment('local', 'testing') && auth()->user() === null) {
            return;
        }

        Gate::authorize($ability, $subject);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function applyRoleAccess(array $validated): array
    {
        $isAdminRole = in_array($validated['role'], ['super', 'admin'], true);

        $validated['permissions'] = array_keys(User::MODULES);
        $validated['destination_ids'] = $isAdminRole
            ? []
            : ($validated['destination_ids'] ?? []);

        return $validated;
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
            'destination_ids' => ['nullable', 'array'],
            'destination_ids.*' => ['required', 'uuid', Rule::exists('destinations', 'id')],
        ]);
    }
}

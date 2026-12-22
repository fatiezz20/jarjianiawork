<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $this->authenticatedUser($request)]);
    }

    public function update(Request $request, UpdateUserProfileInformation $updater): RedirectResponse
    {
        $updater->update($this->authenticatedUser($request), $request->only(['name', 'email']));

        return to_route('profile.edit')->with('status', 'profile-updated');
    }

    public function updatePassword(Request $request, UpdateUserPassword $updater): RedirectResponse
    {
        $updater->update($this->authenticatedUser($request), $request->only([
            'current_password',
            'password',
            'password_confirmation',
        ]));

        return to_route('profile.edit')->with('status', 'password-updated');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active, 401);

        return $user;
    }
}

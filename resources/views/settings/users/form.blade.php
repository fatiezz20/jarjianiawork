<form method="POST" action="{{ $action }}" class="voyages-form">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="voyages-form-grid">
        <div class="field">
            <label for="name">Nom</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="255" required>
            @error('name')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" required>
            @error('email')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="role">Rôle</label>
            <select id="role" name="role" required>
                @foreach (\App\Models\User::ROLES as $role => $label)
                    <option value="{{ $role }}" @selected(old('role', $user->roleForForm()) === $role)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="text-sm text-slate-600 dark:text-slate-300">
                Super Admin : tous les comptes, destinations et opérations. Admin : tous les modules, sans gestion des comptes.
                Destination Manager : consultation des modules autorisés, limitée à ses destinations.
            </p>
            @error('role')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" autocomplete="new-password" @required($method === 'POST') minlength="8">
            @error('password')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirmation</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required($method === 'POST') minlength="8">
        </div>

        <div class="field field-wide">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))>
                Compte actif
            </label>
        </div>

        <fieldset class="field-wide" id="permissions-fieldset">
            <legend>Modules accessibles</legend>
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (\App\Models\User::MODULES as $module => $label)
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 p-3 text-sm dark:border-slate-700">
                        <input type="checkbox" name="permissions[]" value="{{ $module }}"
                            @checked(in_array($module, old('permissions', $user->permissions ?? []), true))>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            @error('permissions')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </fieldset>

        <fieldset class="field-wide" id="destinations-fieldset">
            <legend>Destinations accessibles</legend>
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($destinations as $destination)
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 p-3 text-sm dark:border-slate-700">
                        <input type="checkbox" name="destination_ids[]" value="{{ $destination->id }}"
                            @checked(in_array($destination->id, old('destination_ids', $user->destination_ids ?? []), true))>
                        {{ $destination->nom }}
                    </label>
                @endforeach
            </div>
            @error('destination_ids')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </fieldset>
    </div>

    <div class="voyages-form-actions">
        <button type="submit" class="button button-primary">
            <span class="material-symbols-rounded" aria-hidden="true">save</span>
            {{ $submitLabel }}
        </button>
        <a href="{{ route('settings.users.index') }}" class="button button-secondary">Annuler</a>
    </div>
</form>

<script>
    const roleSelect = document.querySelector('#role');
    const permissionsFieldset = document.querySelector('#permissions-fieldset');
    const destinationsFieldset = document.querySelector('#destinations-fieldset');
    const syncPermissions = () => {
        if (!roleSelect || !permissionsFieldset) return;
        const isAdmin = roleSelect.value === 'super' || roleSelect.value === 'admin';
        permissionsFieldset.hidden = isAdmin;
        permissionsFieldset.querySelectorAll('input').forEach(input => {
            input.disabled = isAdmin;
        });
        destinationsFieldset.hidden = isAdmin;
        destinationsFieldset?.querySelectorAll('input').forEach(input => {
            input.disabled = isAdmin;
        });
    };
    roleSelect?.addEventListener('change', syncPermissions);
    syncPermissions();
</script>

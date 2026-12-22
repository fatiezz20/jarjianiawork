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
                Destination Manager : lecture des modules opérationnels et ajout/modification des programmes, limitée aux destinations accordées. Accès interdit aux modules Agences et Destinations.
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

        <fieldset class="field-wide" id="destinations-fieldset">
            <legend>Destinations accessibles</legend>
            <label class="flex items-center gap-2 rounded-lg border border-slate-200 p-3 text-sm dark:border-slate-700">
                <input id="select-all-destinations" type="checkbox">
                Toutes les destinations actuelles
            </label>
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
    const destinationsFieldset = document.querySelector('#destinations-fieldset');
    const selectAllDestinations = document.querySelector('#select-all-destinations');
    const destinationInputs = destinationsFieldset?.querySelectorAll('input[name="destination_ids[]"]') ?? [];
    const syncDestinationAccess = () => {
        if (!roleSelect || !destinationsFieldset) return;
        const isAdmin = roleSelect.value === 'super' || roleSelect.value === 'admin';
        destinationsFieldset.hidden = isAdmin;
        destinationInputs.forEach(input => {
            input.disabled = isAdmin;
        });
        if (selectAllDestinations) {
            selectAllDestinations.disabled = isAdmin || destinationInputs.length === 0;
            selectAllDestinations.checked = destinationInputs.length > 0
                && Array.from(destinationInputs).every(input => input.checked);
        }
    };
    selectAllDestinations?.addEventListener('change', () => {
        destinationInputs.forEach(input => {
            input.checked = selectAllDestinations.checked;
        });
        syncDestinationAccess();
    });
    destinationInputs.forEach(input => input.addEventListener('change', syncDestinationAccess));
    roleSelect?.addEventListener('change', syncDestinationAccess);
    syncDestinationAccess();
</script>

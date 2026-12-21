<form method="POST" action="{{ $action }}" class="voyages-form">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="voyages-form-grid">
        <div class="field">
            <label for="nom">Nom de l’agence</label>
            <input id="nom" name="nom" type="text" value="{{ old('nom', $agence->nom ?? '') }}" maxlength="255" required>
            @error('nom')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="responsable">Responsable</label>
            <input id="responsable" name="responsable" type="text" value="{{ old('responsable', $agence->responsable ?? '') }}" maxlength="255">
            @error('responsable')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email', $agence->email ?? '') }}" maxlength="255">
            @error('email')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="telephone">Téléphone</label>
            <input id="telephone" name="telephone" type="tel" value="{{ old('telephone', $agence->telephone ?? '') }}" maxlength="255">
            @error('telephone')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="ville">Ville</label>
            <input id="ville" name="ville" type="text" value="{{ old('ville', $agence->ville ?? '') }}" maxlength="255">
            @error('ville')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="pays">Pays</label>
            <input id="pays" name="pays" type="text" value="{{ old('pays', $agence->pays ?? '') }}" maxlength="255">
            @error('pays')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field field-wide">
            <label for="adresse">Adresse</label>
            <textarea id="adresse" name="adresse" rows="3">{{ old('adresse', $agence->adresse ?? '') }}</textarea>
            @error('adresse')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field field-wide">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3">{{ old('notes', $agence->notes ?? '') }}</textarea>
            @error('notes')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="statut">Statut</label>
            <select id="statut" name="statut" required>
                <option value="active" @selected(old('statut', $agence->statut ?? 'active') === 'active')>Active</option>
                <option value="inactive" @selected(old('statut', $agence->statut ?? 'active') === 'inactive')>Inactive</option>
            </select>
            @error('statut')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="voyages-form-actions">
        <button type="submit" class="button button-primary">
            <span class="material-symbols-rounded" aria-hidden="true">save</span>
            {{ $submitLabel }}
        </button>
        <a href="{{ route('agences.index') }}" class="button button-secondary">Annuler</a>
    </div>
</form>

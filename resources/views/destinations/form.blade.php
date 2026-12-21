<form method="POST" action="{{ $action }}" class="voyages-form">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="voyages-form-grid">
        <div class="field field-wide">
            <label for="nom">Nom de la destination</label>
            <input id="nom" name="nom" type="text" value="{{ old('nom', $destination->nom ?? '') }}" maxlength="255" required placeholder="Exemple : Asie">
            @error('nom')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="voyages-form-actions">
        <button type="submit" class="button button-primary">
            <span class="material-symbols-rounded" aria-hidden="true">save</span>
            {{ $submitLabel }}
        </button>
        <a href="{{ route('destinations.index') }}" class="button button-secondary">Annuler</a>
    </div>
</form>

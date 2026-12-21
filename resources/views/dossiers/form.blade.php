<form method="POST" action="{{ $action }}" class="voyages-form">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="voyages-form-grid">
        <div class="field">
            <label for="nom_dossier">Nom du dossier</label>
            <input id="nom_dossier" name="nom_dossier" type="text" value="{{ old('nom_dossier', $dossier->nom_dossier) }}" maxlength="255" required>
            @error('nom_dossier')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="type_dossier">Catégorie</label>
            <select id="type_dossier" name="type_dossier" required>
                <option value="">Choisir une catégorie</option>
                @foreach ($categoryLabels as $category => $label)
                    <option value="{{ $category }}" @selected(old('type_dossier', $dossier->type_dossier) === $category)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('type_dossier')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field field-wide">
            <label for="groupe_agence_id">Groupe et agence</label>
            <select id="groupe_agence_id" name="groupe_agence_id" required>
                <option value="">Choisir un groupe et une agence</option>
                @foreach ($groupesAgences as $groupeAgence)
                    <option value="{{ $groupeAgence->id }}" @selected(old('groupe_agence_id', $dossier->groupe_agence_id) === $groupeAgence->id)>
                        {{ $groupeAgence->groupe->reference }} — {{ $groupeAgence->groupe->nom }}
                        · {{ $groupeAgence->voyageAgence->agence->nom }}
                        · {{ $groupeAgence->groupe->voyage->nom }}
                    </option>
                @endforeach
            </select>
            @error('groupe_agence_id')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="voyages-form-actions">
        <button type="submit" class="button button-primary">
            <span class="material-symbols-rounded" aria-hidden="true">save</span>
            {{ $submitLabel }}
        </button>
        <a href="{{ $cancelUrl }}" class="button button-secondary">Annuler</a>
    </div>
</form>

<form method="POST" action="{{ $action }}" class="voyages-form">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="voyages-form-grid">
        <div class="field">
            <label for="voyage_id">Voyage associé</label>
            <select id="voyage_id" name="voyage_id" required>
                <option value="">Choisir un voyage</option>
                @foreach ($voyages as $voyage)
                    <option value="{{ $voyage->id }}" @selected(old('voyage_id', $groupe->voyage_id) === $voyage->id)>
                        {{ $voyage->nom }} — {{ $voyage->destination }}
                    </option>
                @endforeach
            </select>
            @error('voyage_id')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="agence-selector">Agences participantes</label>
            <select id="agence-selector" name="agence_ids[]" required aria-describedby="agence_ids-help">
                <option value="">Choisir une agence à ajouter</option>
                @foreach ($agences as $agence)
                    <option
                        value="{{ $agence->id }}"
                        @disabled(in_array($agence->id, (array) old('agence_ids', $selectedAgenceIds), true))
                    >
                        {{ $agence->nom }}
                    </option>
                @endforeach
            </select>
            <span id="agence_ids-help">Choisissez une agence dans la liste pour l’ajouter. Sélectionnez entre 1 et 5 agences.</span>

            <div id="selected-agencies" class="selected-agencies" aria-live="polite">
                @foreach ($agences as $agence)
                    @if (in_array($agence->id, (array) old('agence_ids', $selectedAgenceIds), true))
                        <div class="selected-agency" data-agency-id="{{ $agence->id }}">
                            <span>{{ $agence->nom }}</span>
                            <input type="hidden" name="agence_ids[]" value="{{ $agence->id }}">
                            <button type="button" class="selected-agency-remove" aria-label="Retirer {{ $agence->nom }}">
                                <span class="material-symbols-rounded" aria-hidden="true">close</span>
                            </button>
                        </div>
                    @endif
                @endforeach
            </div>

            <span id="selected-agencies-empty" class="selected-agencies-empty">
                Aucune agence sélectionnée.
            </span>
            <span id="agence-selection-count" class="selected-agencies-count" role="status"></span>
            @error('agence_ids')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
            @foreach ($errors->get('agence_ids.*') as $messages)
                @foreach ($messages as $message)
                    <span class="voyages-field-error">{{ $message }}</span>
                @endforeach
            @endforeach
        </div>

        <div class="field">
            <label for="nom">Nom du groupe</label>
            <input id="nom" name="nom" type="text" value="{{ old('nom', $groupe->nom) }}" maxlength="255" required>
            @error('nom')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="reference">Référence</label>
            <input id="reference" name="reference" type="text" value="{{ old('reference', $groupe->reference) }}" maxlength="255" required>
            @error('reference')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="capacite">Capacité (facultatif)</label>
            <input id="capacite" name="capacite" type="number" min="1" value="{{ old('capacite', $groupe->capacite) }}">
            @error('capacite')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="statut">Statut</label>
            <select id="statut" name="statut" required>
                @foreach ($statuts as $value => $label)
                    <option value="{{ $value }}" @selected(old('statut', $groupe->statut ?? 'preparation') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('statut')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="date_depart">Date de départ</label>
            <input id="date_depart" name="date_depart" type="date" value="{{ old('date_depart', $groupe->date_depart?->format('Y-m-d')) }}" required>
            @error('date_depart')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="date_retour">Date de retour</label>
            <input id="date_retour" name="date_retour" type="date" value="{{ old('date_retour', $groupe->date_retour?->format('Y-m-d')) }}" required>
            @error('date_retour')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field field-wide">
            <label for="notes">Notes (facultatif)</label>
            <textarea id="notes" name="notes" rows="3">{{ old('notes', $groupe->notes) }}</textarea>
            @error('notes')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="voyages-form-actions">
        <button type="submit" class="button button-primary">
            <span class="material-symbols-rounded" aria-hidden="true">save</span>
            {{ $submitLabel }}
        </button>
        <a href="{{ route('groupes.index') }}" class="button button-secondary">Annuler</a>
    </div>
</form>

<script>
    const agencySelector = document.querySelector('#agence-selector');
    const selectedAgencies = document.querySelector('#selected-agencies');
    const emptyAgenciesMessage = document.querySelector('#selected-agencies-empty');
    const agencySelectionCount = document.querySelector('#agence-selection-count');

    agencySelector.removeAttribute('name');

    function updateAgencySelection() {
        const count = selectedAgencies.children.length;
        const selectedIds = new Set(Array.from(selectedAgencies.children, selection => selection.dataset.agencyId));

        Array.from(agencySelector.options).forEach(option => {
            if (option.value && !selectedIds.has(option.value)) {
                option.disabled = count >= 5;
            }
        });

        emptyAgenciesMessage.hidden = count > 0;
        agencySelectionCount.textContent = `${count}/5 agences sélectionnées`;
        agencySelector.required = count === 0;
    }

    agencySelector.addEventListener('change', () => {
        const option = agencySelector.selectedOptions[0];
        if (!option.value) return;

        if (selectedAgencies.children.length >= 5) {
            agencySelectionCount.textContent = 'Vous pouvez sélectionner au maximum 5 agences.';
            agencySelector.value = '';
            return;
        }

        const agencyId = option.value;
        const agencyName = option.textContent.trim();
        const selection = document.createElement('div');
        selection.className = 'selected-agency';
        selection.dataset.agencyId = agencyId;

        const name = document.createElement('span');
        name.textContent = agencyName;

        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'agence_ids[]';
        input.value = agencyId;

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'selected-agency-remove';
        removeButton.setAttribute('aria-label', `Retirer ${agencyName}`);
        removeButton.innerHTML = '<span class="material-symbols-rounded" aria-hidden="true">close</span>';

        selection.append(name, input, removeButton);
        selectedAgencies.append(selection);
        option.disabled = true;
        agencySelector.value = '';
        updateAgencySelection();
    });

    selectedAgencies.addEventListener('click', event => {
        const removeButton = event.target.closest('.selected-agency-remove');
        if (!removeButton) return;

        const selection = removeButton.closest('.selected-agency');
        const option = Array.from(agencySelector.options).find(item => item.value === selection.dataset.agencyId);

        selection.remove();
        if (option) option.disabled = false;
        updateAgencySelection();
    });

    updateAgencySelection();
</script>

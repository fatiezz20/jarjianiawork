@php
    $programmeModifie = in_array(old('programme_modifie'), ['1', 1, true], true);
    $programmeSaisi = old('programme_jours', $programmeModifie ? [] : ($voyage->programme_jours ?? []));
    $joursProgramme = collect(is_array($programmeSaisi) ? $programmeSaisi : [])->take(100)->values()
        ->map(fn (mixed $jour, int $index): array => [
            'cle' => $index,
            'titre' => is_string($jour['titre'] ?? null) ? $jour['titre'] : '',
            'description' => is_string($jour['description'] ?? null) ? $jour['description'] : '',
        ])->all();
    $erreursProgramme = array_merge($errors->get('programme_jours'), ...array_values($errors->get('programme_jours.*')));
    $groupesProgramme = $groupesProgramme ?? collect();
    $hotelsProgramme = $hotelsProgramme ?? collect();
    $groupeProgrammeSaisi = old('programme_groupe_id', $groupeProgrammeId ?? null);
    $groupeProgramme = is_string($groupeProgrammeSaisi) ? $groupesProgramme->firstWhere('id', $groupeProgrammeSaisi) : null;
    $groupeProgramme ??= $groupesProgramme->count() === 1 ? $groupesProgramme->first() : null;
    $bornesProgramme = $groupesProgramme->map(fn ($groupe) => [
        'id' => $groupe->id,
        'depart' => $groupe->date_depart->toDateString(),
        'retour' => $groupe->date_retour->toDateString(),
        'date' => $groupe->dateProgramme()->toDateString(),
    ])->values()->all();
    $dateProgramme = old('programme_date_debut', $groupeProgramme?->dateProgramme()->toDateString());
    $dateProgramme = is_string($dateProgramme) ? $dateProgramme : '';
    $programmeInclus = old('programme_inclus', $voyage->programme_inclus ?? '');
    $programmeNonInclus = old('programme_non_inclus', $voyage->programme_non_inclus ?? '');
@endphp

<script src="{{ asset('programme-edition.js') }}"></script>

<form method="POST" action="{{ $action }}" class="voyages-form">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="voyages-form-grid">
        <div class="field">
            <label for="nom">Nom du voyage</label>
            <input id="nom" name="nom" type="text" value="{{ old('nom', $voyage->nom ?? '') }}" maxlength="255" required>
            @error('nom')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="destination">Destination</label>
            <select id="destination" name="destination_id" required>
                <option value="">Choisir une destination</option>
                @foreach ($destinations as $destination)
                    <option value="{{ $destination->id }}" @selected((string) old('destination_id', $voyage->destination_id) === (string) $destination->id)>
                        {{ $destination->nom }}
                    </option>
                @endforeach
            </select>
            @if ($destinations->isEmpty())
                <span class="page-subtitle">Ajoutez d’abord une destination dans Organisation → Destinations.</span>
            @endif
            @error('destination_id')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="duree_jours">Durée (jours)</label>
            <input id="duree_jours" name="duree_jours" type="number" min="1" value="{{ old('duree_jours', $voyage->duree_jours ?? '') }}" required>
            @error('duree_jours')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="statut">Statut</label>
            <select id="statut" name="statut" required>
                <option value="brouillon" @selected(old('statut', $voyage->statut ?? 'brouillon') === 'brouillon')>Brouillon</option>
                <option value="actif" @selected(old('statut', $voyage->statut ?? 'brouillon') === 'actif')>Actif</option>
            </select>
            @error('statut')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field-wide voyages-form-grid" x-data="dateProgramme(@js($bornesProgramme), @js($groupeProgramme?->id), @js($dateProgramme))">
            @if ($groupesProgramme->count() > 1)
                <div class="field">
                    <label for="programme_groupe_id">Groupe</label>
                    <select id="programme_groupe_id" name="programme_groupe_id" @change="selectionnerGroupe($event.target.value)">
                        <option value="">Sélectionner un groupe</option>
                        @foreach ($groupesProgramme as $optionGroupe)
                            <option value="{{ $optionGroupe->id }}" @selected($optionGroupe->id === $groupeProgramme?->id)>{{ $optionGroupe->nom }}</option>
                        @endforeach
                    </select>
                    @error('programme_groupe_id')
                        <span class="voyages-field-error">{{ $message }}</span>
                    @enderror
                </div>
            @elseif ($groupeProgramme)
                <input type="hidden" name="programme_groupe_id" value="{{ $groupeProgramme->id }}">
                @error('programme_groupe_id')
                    <span class="voyages-field-error">{{ $message }}</span>
                @enderror
            @endif

            <div class="field @if ($groupesProgramme->count() <= 1) field-wide @endif">
                <label for="programme_date_debut">Date du Jour 1</label>
                <input id="programme_date_debut" name="programme_date_debut" type="date" value="{{ $dateProgramme }}"
                    min="{{ $groupeProgramme?->date_depart?->toDateString() }}" max="{{ $groupeProgramme?->date_retour?->toDateString() }}"
                    @disabled($groupeProgramme === null) x-model="date" :min="groupe?.depart || null" :max="groupe?.retour || null" :disabled="!groupe">
                @if ($groupesProgramme->isEmpty())
                    <span class="page-subtitle">Créez un groupe pour renseigner la date du premier jour.</span>
                @endif
                @error('programme_date_debut')
                    <span class="voyages-field-error">{{ $message }}</span>
                @enderror
            </div>
        </div>
        @error('programme_pdf')
            <span class="field-wide voyages-field-error" role="alert">{{ $message }}</span>
        @enderror

        <section id="programme-jours" class="field-wide grid gap-3 border-t border-slate-200 pt-4 dark:border-slate-700" aria-labelledby="programme-jours-title">
            <div>
                <h2 id="programme-jours-title" class="text-sm font-semibold">Programme jour par jour</h2>
                <p class="page-subtitle">Facultatif. Chaque journée comporte un titre et peut inclure une description.</p>
            </div>

            @if ($erreursProgramme !== [])
                <ul class="voyages-field-error list-disc pl-5" role="alert">
                    @foreach ($erreursProgramme as $erreur)
                        <li>{{ $erreur }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="grid gap-3" x-data="editionProgramme(@js($joursProgramme), @js(request()->boolean('ajouter_jour') && ! $errors->any()))" x-cloak>
                <input type="hidden" name="programme_modifie" value="1" disabled :disabled="false">
                <template x-for="(jour, index) in jours" :key="jour.cle">
                    <div class="grid gap-3 rounded-xl border border-slate-200 p-3 sm:p-4 dark:border-slate-700">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold" x-text="`Jour ${index + 1}`"></h3>
                            <button type="button" class="button button-secondary" @click="retirerJour(index)" :aria-label="`Retirer le jour ${index + 1}`">
                                <span class="material-symbols-rounded" aria-hidden="true">delete</span> Retirer
                            </button>
                        </div>
                        <div class="field">
                            <label :for="`programme-jour-${jour.cle}-titre`">Titre</label>
                            <input type="text" :id="`programme-jour-${jour.cle}-titre`" :name="`programme_jours[${index}][titre]`"
                                x-model="jour.titre" maxlength="160" required>
                        </div>
                        <div class="field">
                            <label :for="`programme-jour-${jour.cle}-description`">Description (facultative)</label>
                            <textarea :id="`programme-jour-${jour.cle}-description`" :name="`programme_jours[${index}][description]`"
                                x-model="jour.description" rows="3" maxlength="4000"></textarea>
                        </div>
                    </div>
                </template>
                <div>
                    <button type="button" class="button button-secondary" @click="ajouterJour" x-ref="ajouterJour" :disabled="jours.length >= 100">
                        <span class="material-symbols-rounded" aria-hidden="true">add</span> Ajouter un jour
                    </button>
                </div>
            </div>
            <noscript><p class="page-subtitle">Activez JavaScript pour modifier les journées du programme.</p></noscript>
        </section>

        <div class="field">
            <label for="programme_inclus">Inclus</label>
            <textarea id="programme_inclus" name="programme_inclus" rows="4" maxlength="6000">{{ is_string($programmeInclus) ? $programmeInclus : '' }}</textarea>
            @error('programme_inclus')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="programme_non_inclus">Non inclus</label>
            <textarea id="programme_non_inclus" name="programme_non_inclus" rows="4" maxlength="6000">{{ is_string($programmeNonInclus) ? $programmeNonInclus : '' }}</textarea>
            @error('programme_non_inclus')
                <span class="voyages-field-error">{{ $message }}</span>
            @enderror
        </div>

        <section class="field-wide grid gap-3 border-t border-slate-200 pt-4 dark:border-slate-700" aria-labelledby="programme-hotels-title">
            <h2 id="programme-hotels-title" class="text-sm font-semibold">Hôtels</h2>

            @if ($hotelsProgramme->isNotEmpty())
                <ul class="grid gap-2">
                    @foreach ($hotelsProgramme as $hotel)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                            <div>
                                <a href="{{ route('hotels.show', $hotel) }}" class="font-semibold">{{ $hotel->nom }}</a>
                                <p class="page-subtitle">{{ $hotel->ville }}, {{ $hotel->pays }}</p>
                            </div>
                            <span class="page-subtitle">{{ $hotel->pivot->nombre_nuits }} {{ (int) $hotel->pivot->nombre_nuits === 1 ? 'nuit' : 'nuits' }}</span>
                        </li>
                    @endforeach
                </ul>
            @elseif ($voyage->exists)
                <p class="page-subtitle">Aucun hôtel associé à ce voyage.</p>
            @else
                <p class="page-subtitle">Enregistrez le voyage pour y associer un hôtel.</p>
            @endif
        </section>
    </div>

    <div class="voyages-form-actions">
        <button type="submit" class="button button-primary">
            <span class="material-symbols-rounded" aria-hidden="true">save</span>
            {{ $submitLabel }}
        </button>
        <a href="{{ route('voyages.index') }}" class="button button-secondary">Annuler</a>
    </div>
</form>

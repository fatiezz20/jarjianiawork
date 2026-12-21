@php
    $prestationEdition = $estEdition ? [
        ...$transport->only(['transporteur_id', 'type_vehicule', 'modele_vehicule', 'annee_vehicule', 'capacite', 'devise', 'mode_tarification_prevu']),
        'date_debut' => $transport->date_debut->format('Y-m-d'),
        'date_fin' => $transport->date_fin->format('Y-m-d'),
        'zones' => $transport->zones->isEmpty() ? [['pays' => '', 'ville' => '']] : $transport->zones->map->only(['pays', 'ville'])->all(),
    ] : null;
    $prestationsInitiales = old('prestations', $estEdition ? [$prestationEdition] : []);
    if (! is_array($prestationsInitiales)) {
        $prestationsInitiales = [];
    }
    if ($estEdition) {
        $saisie = $prestationsInitiales[0] ?? [];
        $prestationsInitiales = [is_array($saisie) && is_array($saisie['zones'] ?? null) && $saisie['zones'] !== [] ? $saisie : $prestationEdition];
        if ($tarificationVerrouillee || ($deviseVerrouillee ?? false)) {
            $prestationsInitiales[0]['devise'] = $prestationEdition['devise'];
        }
        if ($tarificationVerrouillee) {
            $prestationsInitiales[0]['mode_tarification_prevu'] = $prestationEdition['mode_tarification_prevu'];
        }
    }
    $formulaireTransport = [
        'voyages' => ($estEdition ? collect([$voyage]) : $voyages)->map(fn ($option) => [
            'id' => $option->id,
            'groupes' => ($estEdition ? collect([$groupe]) : $option->groupes)->map(fn ($g) => [
                'id' => $g->id, 'label' => $g->nom,
                'debut' => $g->date_depart->format('Y-m-d'), 'fin' => $g->date_retour->format('Y-m-d'),
                'joursProgramme' => array_map(fn (array $jour): array => [
                    'date' => $jour['date'], 'titre' => $jour['titre'], 'trajet' => $jour['trajet'],
                    'trajets_extra' => $jour['trajets_extra'],
                ], $programmesGroupes[$g->id] ?? []),
            ])->values()->all(),
        ])->values()->all(),
        'voyageId' => $estEdition ? $voyage->id : old('voyage_id', $voyage?->id ?? ''),
        'groupeId' => $estEdition ? $groupe->id : old('groupe_id', $groupe?->id ?? ''),
        'organisation' => $estEdition ? 'unique' : old('organisation', 'unique'),
        'estEdition' => $estEdition,
        'prestationsInitiales' => $prestationsInitiales,
        'paysInitial' => is_string(request()->query('pays')) ? Str::limit(request()->query('pays'), 100, '') : '',
    ];
@endphp

<script src="{{ asset('transport.js') }}"></script>
<form method="POST" class="{{ $estEdition ? 'transport-edit-form' : 'transport-create-form' }}" x-data="transportForm(@js($formulaireTransport))"
    action="{{ $estEdition ? route('transport.update', $transport) : route('transport.store') }}"
    @submit="$refs.prestations.value = donnees()">
    @csrf
    @if ($estEdition)
        @method('PUT')
        <input type="hidden" name="voyage_id" value="{{ $voyage->id }}">
        <input type="hidden" name="groupe_id" value="{{ $groupe->id }}">
    @else
        <section class="transport-create-step" aria-labelledby="transport-voyage-groupe">
            <h2 id="transport-voyage-groupe">1. Voyage et Groupe</h2>
            <div class="transport-selects">
                <div class="dossiers-filter">
                    <label for="nouveau-voyage">Voyage</label>
                    <select id="nouveau-voyage" name="voyage_id" x-model="voyageId" @change="changerVoyage($event.target.value)" required>
                        @foreach ($voyages as $option)
                            <option value="{{ $option->id }}">{{ $option->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="dossiers-filter">
                    <label for="nouveau-groupe">Groupe</label>
                    <select id="nouveau-groupe" name="groupe_id" x-model="groupeId" required>
                        <option value="">Choisir un groupe</option>
                        <template x-for="option in groupes" :key="option.id">
                            <option :value="option.id" x-text="option.label"></option>
                        </template>
                    </select>
                    <small x-show="groupes.length === 0" x-cloak>Créez d’abord un groupe pour ce voyage.</small>
                </div>
            </div>
        </section>
    @endif
    <input type="hidden" name="organisation" :value="organisation">
    <input type="hidden" name="prestations_json" x-ref="prestations">

    @unless ($estEdition)
        <div class="transport-create-step-divider" x-show="groupeId" x-cloak>
            <fieldset class="transport-create-step">
                <legend>2. Organisation du transport</legend>
                <div class="transport-choices transport-create-choices">
                    <label><input type="radio" name="type_organisation" x-model="organisation" value="unique"> Un seul transport</label>
                    <label><input type="radio" name="type_organisation" x-model="organisation" value="multiple"> Plusieurs transports</label>
                </div>
            </fieldset>
        </div>
    @endunless

    <template x-if="groupeId && organisation === 'unique'">
        <div class="{{ $estEdition ? 'transport-block-body' : 'transport-block transport-create-card' }}">
            @unless ($estEdition)
                <h2>3. Prestation de transport</h2>
            @endunless
            @include('transport.prestation-fields', ['prestationUnique' => true, 'estEdition' => $estEdition])
        </div>
    </template>

    @unless ($estEdition)
        <template x-if="groupeId && organisation === 'multiple'">
            <div class="transport-create-step transport-create-countries">
                <fieldset class="transport-create-step">
                    <legend>3. Organisation par pays</legend>
                    <div class="transport-choices transport-create-choices">
                        <label><input type="radio" name="portee_pays" :checked="portee === 'un'" @change="changerPortee('un')"> Un seul pays</label>
                        <label><input type="radio" name="portee_pays" :checked="portee === 'plusieurs'" @change="changerPortee('plusieurs')"> Plusieurs pays</label>
                    </div>
                    <label class="field" x-show="portee === 'plusieurs'">
                        Nombre de pays
                        <select :value="paysMultiples.length" @change="ajusterPays($event.target.value)">
                            @for ($nombre = 2; $nombre <= 20; $nombre++)
                                <option value="{{ $nombre }}">{{ $nombre }} pays</option>
                            @endfor
                        </select>
                    </label>
                </fieldset>
                <template x-for="(pays, index) in paysMultiples" :key="pays.cle">
                    <section class="transport-block transport-create-card" :aria-labelledby="'transport-pays-' + pays.cle">
                        <h3 class="transport-create-card-title" :id="'transport-pays-' + pays.cle">
                            <span class="material-symbols-rounded" aria-hidden="true">language</span>
                            <span x-text="'Pays ' + (index + 1) + (pays.nom ? ' — ' + pays.nom : '')"></span>
                        </h3>
                        <label class="field">Nom du pays <input x-model="pays.nom" maxlength="100" required></label>
                        <fieldset class="transport-create-step">
                            <legend class="transport-field-title">Organisation dans ce pays</legend>
                            <div class="transport-choices transport-create-choices">
                                <label><input type="radio" :name="'organisation_pays_' + pays.cle" :checked="pays.mode === 'unique'" @change="changerModePays(pays, 'unique')"> Un seul transport pour ce pays</label>
                                <label><input type="radio" :name="'organisation_pays_' + pays.cle" :checked="pays.mode === 'plusieurs'" @change="changerModePays(pays, 'plusieurs')"> Plusieurs transports pour ce pays</label>
                            </div>
                        </fieldset>
                        <label class="field" x-show="pays.mode === 'plusieurs'">
                            Nombre de transports
                            <select :value="pays.prestations.length" @change="ajusterPrestations(pays, $event.target.value)">
                                @for ($nombre = 2; $nombre <= 20; $nombre++)
                                    <option value="{{ $nombre }}">{{ $nombre }} transports</option>
                                @endfor
                            </select>
                        </label>
                        <template x-for="(prestation, position) in pays.prestations" :key="prestation.cle">
                            <section class="transport-block transport-create-card" :aria-labelledby="'transport-prestation-' + prestation.cle">
                                <h4 class="transport-create-card-title" :id="'transport-prestation-' + prestation.cle">
                                    <span class="material-symbols-rounded" aria-hidden="true">location_on</span>
                                    <span x-text="(pays.mode === 'plusieurs' ? 'Transport ' + (position + 1) : 'Transport') + (prestation.zones[0].ville ? ' — ' + prestation.zones[0].ville : '')"></span>
                                </h4>
                                @include('transport.prestation-fields', ['prestationUnique' => false, 'estEdition' => false])
                            </section>
                        </template>
                    </section>
                </template>
            </div>
        </template>
    @endunless

    <div class="transport-inline" x-show="groupeId && (organisation === 'unique' || (paysMultiples.length > 0 && paysMultiples.every(pays => pays.prestations.length > 0)))" x-cloak>
        <button type="submit" class="button button-primary">
            <span class="material-symbols-rounded" aria-hidden="true">save</span> {{ $estEdition ? 'Enregistrer les modifications' : 'Enregistrer' }}
        </button>
        @if ($estEdition)
            <a class="button button-secondary" href="{{ route('transport.show', $transport) }}">Annuler</a>
        @endif
    </div>
</form>

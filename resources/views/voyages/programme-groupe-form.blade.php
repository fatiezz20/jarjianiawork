@extends('layouts.index')

@section('content')
    <section class="dossiers-overview activites-page" aria-labelledby="programme-edition-titre">
        <header class="dossiers-heading activites-heading">
            <div class="flex items-center gap-3">
                <span class="material-symbols-rounded activites-heading-icon icon-accent-blue" aria-hidden="true">event_note</span>
                <h1 id="programme-edition-titre">Préparer le programme du groupe</h1>
            </div>
            <a href="{{ route('programmes.index') }}" class="button button-secondary">
                Retour au tableau
            </a>
        </header>

        @if ($errors->any())
            <div class="activites-errors" role="alert">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $erreur)
                        <li>{{ $erreur }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('programmes.edit') }}" class="activites-form" data-programme-edition-selection>
            <div class="activites-fields">
                <div class="field">
                    <label for="programme-edition-voyage">Voyage</label>
                    <select id="programme-edition-voyage" name="voyage_id" @disabled($voyages->isEmpty())>
                        <option value="">Sélectionner un voyage</option>
                        @foreach ($voyages as $optionVoyage)
                            <option value="{{ $optionVoyage->id }}" @selected($optionVoyage->id === $voyage?->id)>{{ $optionVoyage->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="programme-edition-groupe">Groupe</label>
                    <select id="programme-edition-groupe" name="groupe_id" @disabled($groupes->isEmpty())>
                        <option value="">{{ $voyage === null ? 'Choisissez d’abord un voyage' : 'Sélectionner un groupe' }}</option>
                        @foreach ($groupes as $optionGroupe)
                            <option value="{{ $optionGroupe->id }}" @selected($optionGroupe->id === $groupe?->id)>{{ $optionGroupe->nom }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <noscript>
                <button type="submit" class="button button-secondary" @disabled($voyages->isEmpty())>Afficher le groupe</button>
            </noscript>
        </form>

        @if ($groupe !== null)
            @php
                $titreProgramme = old('programme_titre', $groupe->programme_titre ?? '');
                $dateDepart = $groupe->date_depart->toDateString();
                $dateRetour = $groupe->date_retour->toDateString();
                $dateDebut = old('programme_date_debut', $dateDebutProgramme->toDateString());
                $dateFin = old('programme_date_fin', $dateFinProgramme->toDateString());
                $lireDate = static function (mixed $valeur): ?DateTimeImmutable {
                    if (! is_string($valeur) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valeur)) {
                        return null;
                    }

                    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

                    return $date !== false && $date->format('Y-m-d') === $valeur ? $date : null;
                };
                $premierJour = $lireDate($dateDebut);
                $dernierJour = $lireDate($dateFin);
                $datesProgramme = [];
                if ($premierJour !== null && $dernierJour !== null && $dateDebut >= $dateDepart && $dateFin <= $dateRetour
                    && $premierJour <= $dernierJour && $premierJour->diff($dernierJour)->days < $maximumJours) {
                    $datesProgramme = iterator_to_array(new DatePeriod($premierJour, new DateInterval('P1D'), $dernierJour, DatePeriod::INCLUDE_END_DATE));
                }
                $joursSaisis = old('programme_jours', []);
                $joursEdition = array_filter(
                    array_replace($jours, is_array($joursSaisis) ? $joursSaisis : []),
                    fn ($date) => is_string($date) && $date >= $dateDepart && $date <= $dateRetour,
                    ARRAY_FILTER_USE_KEY,
                );
            @endphp

            <dl class="activites-summary">
                <div>
                    <dt>Date de départ</dt>
                    <dd><time datetime="{{ $dateDepart }}">{{ $groupe->date_depart->format('d/m/Y') }}</time></dd>
                </div>
                <div>
                    <dt>Date de retour</dt>
                    <dd><time datetime="{{ $dateRetour }}">{{ $groupe->date_retour->format('d/m/Y') }}</time></dd>
                </div>
                <div>
                    <dt>Durée</dt>
                    <dd>{{ $duree }} {{ $duree === 1 ? 'jour' : 'jours' }}</dd>
                </div>
            </dl>

            <form method="POST" action="{{ route('programmes.update', $groupe) }}" class="activites-form" data-programme-edition-form data-maximum-jours="{{ $maximumJours }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="voyage_id" value="{{ $voyage->id }}">

                <section class="activites-section" aria-labelledby="programme-informations-titre">
                    <h2 id="programme-informations-titre">Informations du programme</h2>
                    <div class="activites-fields">
                        <div class="field">
                            <label for="programme_titre">Titre du programme</label>
                            <input id="programme_titre" name="programme_titre" type="text" maxlength="160" required value="{{ is_string($titreProgramme) ? $titreProgramme : '' }}">
                        </div>
                    </div>
                    <div class="activites-fields">
                        <div class="field">
                            <label for="programme_date_debut">Date de début du programme</label>
                            <input id="programme_date_debut" name="programme_date_debut" type="date" value="{{ $premierJour?->format('Y-m-d') }}"
                                min="{{ $dateDepart }}" max="{{ $dateRetour }}" required>
                        </div>
                        <div class="field">
                            <label for="programme_date_fin">Date de fin du programme</label>
                            <input id="programme_date_fin" name="programme_date_fin" type="date" value="{{ $dernierJour?->format('Y-m-d') }}"
                                min="{{ $dateDepart }}" max="{{ $dateRetour }}" aria-describedby="programme-edition-dates-message" required>
                        </div>
                    </div>
                </section>

                <section class="activites-section" aria-labelledby="programme-edition-jours-titre">
                    <div class="activites-section-header">
                        <h2 id="programme-edition-jours-titre">Programme de transport par jour</h2>
                        <span class="activites-badge" role="status" data-programme-edition-duree>{{ count($datesProgramme) }} {{ count($datesProgramme) < 2 ? 'jour' : 'jours' }}</span>
                    </div>
                    <p id="programme-edition-dates-message" class="activites-muted" @if ($datesProgramme !== []) hidden @endif>Choisissez un début et une fin dans les dates du groupe.</p>
                    <div class="transport-block-body" data-programme-edition-jours>
                        @foreach ([...$datesProgramme, null] as $index => $dateJour)
                            @if ($loop->last)
                                <template data-programme-edition-modele>
                            @endif
                            @php
                                $dateIso = $dateJour?->format('Y-m-d');
                                $jour = $dateIso === null ? [] : ($joursEdition[$dateIso] ?? []);
                            @endphp
                            <details class="transport-block min-w-0" data-programme-edition-jour="{{ $dateIso }}" @if ($dateIso !== null && ($loop->first || $errors->has('programme_jours.'.$dateIso.'.*'))) open @endif>
                                <summary>
                                    <span data-programme-edition-numero>@if ($dateIso !== null)Jour {{ $index + 1 }}@endif</span>
                                    <time class="activites-muted block font-normal" datetime="{{ $dateIso }}" data-programme-edition-date>{{ $dateJour?->format('d/m/Y') }}</time>
                                </summary>
                                <div class="transport-block-body">
                                    <div class="activites-fields">
                                        <div class="field">
                                            <label for="programme-jour-{{ $dateIso }}-titre" data-programme-edition-libelle="titre">Titre</label>
                                            <input id="programme-jour-{{ $dateIso }}-titre" name="programme_jours[{{ $dateIso }}][titre]" type="text" maxlength="160"
                                                data-programme-edition-champ="titre" value="{{ is_string($jour['titre'] ?? null) ? $jour['titre'] : '' }}">
                                        </div>
                                        <div class="field">
                                            <label for="programme-jour-{{ $dateIso }}-hotel_id" data-programme-edition-libelle="hotel_id">Hôtel</label>
                                            <select id="programme-jour-{{ $dateIso }}-hotel_id" name="programme_jours[{{ $dateIso }}][hotel_id]" data-programme-edition-champ="hotel_id">
                                                <option value="">{{ $hotelsProgramme->isEmpty() ? 'Aucun hôtel associé à ce voyage' : 'Aucun hôtel' }}</option>
                                                @foreach ($hotelsProgramme as $hotel)
                                                    <option value="{{ $hotel->id }}" @selected(($jour['hotel_id'] ?? null) === $hotel->id)>
                                                        {{ $hotel->nom }}@if (filled($hotel->ville)) · {{ $hotel->ville }}@endif
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="field">
                                        <label for="programme-jour-{{ $dateIso }}-trajets" data-programme-edition-libelle="trajets">Trajet</label>
                                        <textarea id="programme-jour-{{ $dateIso }}-trajets" name="programme_jours[{{ $dateIso }}][trajets]" rows="3" maxlength="4000"
                                            data-programme-edition-champ="trajets">{{ is_string($jour['trajets'] ?? null) ? $jour['trajets'] : '' }}</textarea>
                                    </div>
                                    @php($trajetsExtra = $jour['trajets_extra'] ?? [])
                                    <input type="hidden" name="programme_jours[{{ $dateIso }}][trajets_extra]" data-programme-edition-extras-valeurs
                                        value="{{ is_string($trajetsExtra) ? $trajetsExtra : json_encode(is_array($trajetsExtra) ? $trajetsExtra : [], JSON_INVALID_UTF8_SUBSTITUTE) }}">
                                    <div class="transport-block-body empty:hidden" data-programme-edition-extras></div>
                                    <div class="flex">
                                        <button type="button" class="button button-secondary" data-programme-edition-extra-ajouter>
                                            <span class="material-symbols-rounded" aria-hidden="true">add</span>
                                            Ajouter un trajet extra
                                        </button>
                                    </div>
                                </div>
                            </details>
                            @if ($loop->last)
                                </template>
                            @endif
                        @endforeach
                    </div>
                    <template data-programme-edition-extra-modele>
                        <div class="transport-block" data-programme-edition-extra>
                            <div class="activites-fields">
                                <label class="field">
                                    <span class="text-sm font-semibold">Trajet extra</span>
                                    <textarea rows="2" maxlength="4000" data-programme-edition-extra-trajet></textarea>
                                </label>
                                <label class="field">
                                    <span class="text-sm font-semibold">Inclusion</span>
                                    <select data-programme-edition-extra-statut>
                                        <option value="0">Non inclus</option>
                                        <option value="1">Inclus</option>
                                    </select>
                                </label>
                            </div>
                            <div class="flex justify-end">
                                <button type="button" class="button button-secondary" data-programme-edition-extra-retirer>
                                    <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                    Retirer ce trajet extra
                                </button>
                            </div>
                        </div>
                    </template>
                    <script type="application/json" data-programme-edition-donnees>@json($joursEdition)</script>
                </section>

                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="button activites-primary">
                        <span class="material-symbols-rounded" aria-hidden="true">save</span> Enregistrer le programme
                    </button>
                    <a href="{{ route('programmes.index') }}" class="button button-secondary">Annuler</a>
                </div>
            </form>
        @endif
    </section>

    <script src="{{ asset('programme-groupe-edition.js') }}" defer></script>
@endsection

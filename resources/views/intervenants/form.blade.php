@extends('layouts.index')

@section('content')
    @php
        $titre = $intervenant->exists ? 'Modifier l’intervenant' : 'Ajouter un intervenant';
        $retour = $intervenant->exists ? route('intervenants.show', $intervenant) : route('intervenants.index');
        $valeur = function (string $champ, mixed $defaut = null): string {
            $saisie = old($champ, $defaut);

            return is_scalar($saisie) ? (string) $saisie : '';
        };
        $configuration = [
            'groupes' => $groupesParVoyage,
            'transports' => $transportsParGroupe,
            'programmes' => $programmesParGroupe,
            'voyageId' => $valeur('voyage_id', $voyageId),
            'groupeId' => $valeur('groupe_id', $groupeId),
            'type' => $valeur('type', $intervenant->type ?? 'guide'),
            'origine' => $valeur('origine', $intervenant->origine ?? 'independant'),
            'transportId' => $valeur('transport_id', $intervenant->transport_id),
            'dateDebut' => $valeur('date_debut', $intervenant->date_debut?->toDateString()),
            'dateFin' => $valeur('date_fin', $intervenant->date_fin?->toDateString()),
            'mode' => $valeur('mode_tarification', $intervenant->mode_tarification ?? 'journalier'),
            'prix' => $valeur('prix', $intervenant->prix),
            'devise' => $valeur('devise', $intervenant->devise),
            'nombreJours' => $valeur('nombre_jours', $intervenant->nombre_jours),
            'prixProgramme' => old('prix_programme', $intervenant->prixProgramme()),
            'tarifHistorique' => $intervenant->mode_tarification === 'journalier' && $intervenant->prix !== null && $intervenant->tarifs_programme === null
                ? ['groupe' => $intervenant->groupe_id, 'prix' => $intervenant->prix, 'nombreJours' => $intervenant->nombre_jours, 'devise' => $intervenant->devise]
                : null,
        ];
        $langueSelectionnee = $valeur('langue', $intervenant->langue);
        $langues = ['Français', 'Anglais', 'Arabe', 'Espagnol', 'Italien', 'Allemand', 'Portugais', 'Turc', 'Malais', 'Mandarin', 'Vietnamien', 'Thaï'];
        if ($langueSelectionnee !== '' && ! in_array($langueSelectionnee, $langues, true)) {
            $langues[] = $langueSelectionnee;
        }
    @endphp

    <section class="dossiers-overview activites-page" aria-labelledby="intervenant-titre">
        <header class="dossiers-heading activites-heading">
            <div class="flex items-center gap-3">
                <span class="material-symbols-rounded activites-heading-icon icon-accent-amber" aria-hidden="true">badge</span>
                <div>
                    <h1 id="intervenant-titre">{{ $titre }}</h1>
                    <p>Guide local ou accompagnateur de Jarjinia</p>
                </div>
            </div>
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

        @if ($voyages->isEmpty())
            <p class="activites-muted">Créez un groupe dans un voyage pour ajouter un intervenant.</p>
            <div class="flex flex-wrap gap-2">
                <a class="button activites-primary" href="{{ route('groupes.create') }}">Créer un groupe</a>
                <a class="button button-secondary" href="{{ $retour }}">Retour au tableau</a>
            </div>
        @else
            <script src="{{ asset('intervenants.js') }}"></script>
            <form class="activites-form" method="POST" action="{{ $intervenant->exists ? route('intervenants.update', $intervenant) : route('intervenants.store') }}"
                x-data="intervenantForm(@js($configuration))" @submit="$refs.prixProgrammeJson.value = donneesProgramme()" x-cloak>
                @csrf
                @if ($intervenant->exists)
                    @method('PUT')
                @endif
                <input type="hidden" name="tarification_programme" value="1" :disabled="!tarificationProgramme">
                <input type="hidden" name="prix_programme_json" x-ref="prixProgrammeJson" :disabled="!tarificationProgramme">

                <div class="activites-fields">
                    <div class="field">
                        <label for="intervenant-voyage">Voyage</label>
                        <select id="intervenant-voyage" name="voyage_id" x-model="voyageId" @change="changerVoyage($event.target.value)" required>
                            <option value="">Sélectionner un voyage</option>
                            @foreach ($voyages as $voyage)
                                <option value="{{ $voyage->id }}">{{ $voyage->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="intervenant-groupe">Groupe</label>
                        <select id="intervenant-groupe" name="groupe_id" x-model="groupeId" @change="changerGroupe($event.target.value)" :disabled="!voyageId" required>
                            <option value="" x-text="voyageId ? 'Sélectionner un groupe' : 'Choisissez d’abord un voyage'">Sélectionner un groupe</option>
                            <template x-for="groupe in groupesDuVoyage" :key="groupe.id">
                                <option :value="groupe.id" x-text="groupe.nom"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <fieldset class="min-w-0">
                    <legend class="mb-2 text-sm font-semibold">Type d’intervenant</legend>
                    <div class="transport-choices flex-col !items-start">
                        @foreach (\App\Models\Intervenant::TYPES as $type => $libelle)
                            <label>
                                <input type="radio" name="type" value="{{ $type }}" x-model="type" @change="actualiserTransport()" required>
                                {{ $libelle }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <section class="activites-section" aria-label="Informations de l’intervenant">
                    <fieldset x-show="type === 'guide'" :disabled="type !== 'guide'" class="min-w-0">
                        <legend class="mb-2 text-base font-semibold">Origine du guide</legend>
                        <div class="transport-choices flex-col !items-start">
                            @foreach (\App\Models\Intervenant::ORIGINES as $origine => $libelle)
                                <label>
                                    <input type="radio" name="origine" value="{{ $origine }}" x-model="origine" @change="actualiserTransport()" required>
                                    {{ $libelle }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="field" x-show="guideTransport">
                        <label for="intervenant-transport">Transport associé au groupe</label>
                        <select id="intervenant-transport" name="transport_id" x-model="transportId" @change="changerTransport($event.target.value)" :disabled="!guideTransport" :required="guideTransport" aria-describedby="intervenant-transport-aide">
                            <option value="">Sélectionner un transport</option>
                            <template x-for="transport in transportsDuGroupe" :key="transport.id">
                                <option :value="transport.id" x-text="transport.libelle"></option>
                            </template>
                        </select>
                        <small id="intervenant-transport-aide" class="activites-muted" x-show="transportsDuGroupe.length === 0" x-text="groupeId ? 'Aucun transport associé à ce groupe.' : 'Choisissez d’abord un groupe.'"></small>
                    </div>

                    <div class="activites-fields">
                        <div class="field field-wide">
                            <label for="intervenant-nom">Nom et prénom</label>
                            <input id="intervenant-nom" name="nom" value="{{ $valeur('nom', $intervenant->nom) }}" maxlength="150" placeholder="Nom de la personne" required>
                        </div>
                        <div class="field">
                            <label for="intervenant-contact">Téléphone / WhatsApp</label>
                            <input id="intervenant-contact" name="contact" type="tel" value="{{ $valeur('contact', $intervenant->contact) }}" maxlength="50" placeholder="Numéro de contact">
                        </div>
                        <div class="field">
                            <label for="intervenant-langue">Langue</label>
                            <select id="intervenant-langue" name="langue">
                                <option value="">Sélectionner une langue</option>
                                @foreach ($langues as $langue)
                                    <option value="{{ $langue }}" @selected($langue === $langueSelectionnee)>{{ $langue }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="intervenant-pays">Pays</label>
                            <input id="intervenant-pays" name="pays" value="{{ $valeur('pays', $intervenant->pays) }}" placeholder="Ex. Malaisie" maxlength="120" required>
                        </div>
                        <div class="field">
                            <label for="intervenant-ville">Ville / Zone (facultatif)</label>
                            <input id="intervenant-ville" name="ville" value="{{ $valeur('ville', $intervenant->ville) }}" placeholder="Ex. Kuala Lumpur" maxlength="120">
                        </div>
                        <div class="field">
                            <label for="intervenant-debut">Date de début</label>
                            <input id="intervenant-debut" name="date_debut" type="date" x-model="dateDebut" @change="dateDebutManuelle = Boolean($event.target.value); actualiserNombreJours()" required>
                        </div>
                        <div class="field">
                            <label for="intervenant-fin">Date de fin</label>
                            <input id="intervenant-fin" name="date_fin" type="date" x-model="dateFin" @change="dateFinManuelle = Boolean($event.target.value); actualiserNombreJours()" :min="dateDebut || null" required>
                        </div>
                    </div>
                </section>

                <section class="activites-section" aria-labelledby="intervenant-cout">
                    <h2 id="intervenant-cout" x-text="type === 'guide' ? 'Coût du guide' : 'Coût de l’accompagnateur'">Coût du guide</h2>

                    <fieldset>
                        <legend class="sr-only">Mode de tarification</legend>
                        <div class="transport-choices">
                            @foreach (\App\Models\Intervenant::MODES as $mode => $libelle)
                                <label @if ($mode === 'inclus') x-show="guideTransport" @endif>
                                    <input type="radio" name="mode_tarification" value="{{ $mode }}" x-model="mode" @if ($mode === 'inclus') :disabled="!transportSelectionne" @endif required>
                                    {{ $libelle }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="activites-fields" x-show="mode !== 'inclus'">
                        <div class="field" x-show="!tarificationProgramme">
                            <label for="intervenant-prix" x-text="devise ? `Prix (${devise})` : 'Prix'">Prix</label>
                            <input id="intervenant-prix" name="prix" type="text" inputmode="decimal" pattern="[0-9]{1,8}([.,][0-9]{1,2})?" maxlength="11" x-model="prix" :disabled="mode === 'inclus' || tarificationProgramme" placeholder="Montant">
                        </div>
                        <div class="field" x-show="mode === 'journalier' && !tarificationProgramme">
                            <label for="intervenant-jours">Nombre de jours</label>
                            <input id="intervenant-jours" name="nombre_jours" type="number" min="1" :max="maximumJours || null" step="1" x-model="nombreJours" @input="nombreJoursManuel = Boolean($event.target.value)" :disabled="mode !== 'journalier' || tarificationProgramme" :placeholder="maximumJours || null">
                        </div>
                        <div class="field">
                            <label for="intervenant-devise">Devise</label>
                            <select id="intervenant-devise" name="devise" x-model="devise" @change="deviseManuelle = Boolean($event.target.value)" :disabled="mode === 'inclus'" :required="prixSaisi">
                                <option value="">Sélectionner une devise</option>
                                <template x-for="code in devises" :key="code">
                                    <option :value="code" x-text="code"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <p class="activites-muted" x-show="mode === 'journalier' && groupeId && !programmeDuGroupe.length">Aucun programme enregistré pour ce groupe.</p>
                    <template x-if="tarificationProgramme">
                        <div class="grid min-w-0 gap-3">
                            <h3 class="text-sm font-semibold">Programme par jour</h3>
                            <p class="activites-muted" x-show="joursDuProgramme.length === 0">Aucune journée du programme sur cette période.</p>
                            <p class="activites-muted" x-show="tarifHistoriqueActif">
                                Tarif journalier enregistré
                                <span x-text="tarifHistorique ? `${tarifHistorique.prix.replace('.', ',')} ${tarifHistorique.devise}` : ''"></span>
                                pour <span x-text="nombreJoursHistoriques"></span> jour(s).
                            </p>
                            <template x-for="jour in joursDuProgramme" :key="jour.date">
                                <article class="transport-block grid min-w-0 gap-3">
                                    <div class="grid items-center gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(7rem,10rem)]">
                                        <div class="min-w-0 break-words" :id="'intervenant-jour-' + jour.date">
                                            <h4 class="font-semibold" x-text="'Jour ' + jour.numero + (jour.titre ? ' — ' + jour.titre : '')"></h4>
                                            <time class="activites-muted block text-sm" :datetime="jour.date" x-text="libelleJour(jour.date)"></time>
                                        </div>
                                        <label class="field">
                                            <span x-text="devise ? `Prix du jour (${devise})` : 'Prix du jour'">Prix du jour</span>
                                            <input type="text" inputmode="decimal" pattern="[0-9]{1,8}([.,][0-9]{1,2})?" maxlength="11"
                                                x-model="prixProgramme[jour.date].prix" :aria-describedby="'intervenant-jour-' + jour.date">
                                        </label>
                                    </div>

                                    <div class="grid gap-1" x-show="jour.description || jour.trajet">
                                        <p class="text-sm font-semibold">Description</p>
                                        <p class="transport-detail-note m-0 break-words text-sm" x-text="jour.description || jour.trajet"></p>
                                        <p class="transport-detail-note m-0 break-words text-sm" x-show="jour.description && jour.trajet && jour.description !== jour.trajet" x-text="jour.trajet"></p>
                                    </div>

                                    <template x-if="Object.keys(jour.trajets_extra).length">
                                        <div class="grid gap-2">
                                            <h5 class="text-sm font-semibold">Visites extra</h5>
                                            <ul class="m-0 grid list-none gap-2 p-0 text-sm">
                                                <template x-for="(visite, cle) in jour.trajets_extra" :key="cle">
                                                    <li class="grid min-w-0 items-center gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(7rem,10rem)]">
                                                        <span class="transport-detail-note break-words" :id="'intervenant-extra-' + cle" x-text="visite"></span>
                                                        <label class="field">
                                                            <span x-text="devise ? `Prix de l’extra (${devise})` : 'Prix de l’extra'">Prix de l’extra</span>
                                                            <input type="text" inputmode="decimal" pattern="[0-9]{1,8}([.,][0-9]{1,2})?" maxlength="11"
                                                                x-model="prixProgramme[jour.date].extras[cle]" :aria-describedby="'intervenant-extra-' + cle">
                                                        </label>
                                                    </li>
                                                </template>
                                            </ul>
                                        </div>
                                    </template>
                                </article>
                            </template>
                        </div>
                    </template>

                    <div class="activites-total" role="status" aria-live="polite">
                        <span x-text="type === 'guide' ? 'Total guide' : 'Total accompagnateur'">Total guide</span>
                        <strong x-text="libelleTotal">En attente</strong>
                    </div>
                </section>

                <footer class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="button activites-primary">{{ $intervenant->exists ? 'Enregistrer les modifications' : 'Enregistrer' }}</button>
                    <a class="button button-secondary" href="{{ $retour }}">Annuler</a>
                </footer>
            </form>
            <noscript><p class="activites-errors">Activez JavaScript pour utiliser le formulaire.</p></noscript>
        @endif
    </section>
@endsection

@extends('layouts.index')

@section('content')
    @php
        $titre = $fiche->exists ? 'Modifier les entrées et activités' : 'Ajouter Entrées & Activités';
        $retour = $fiche->exists ? route('activites.show', $fiche) : route('activites.index');
        $configuration = [
            'groupes' => $voyages->mapWithKeys(fn ($voyage) => [$voyage->id => $voyage->groupes->map->only(['id', 'nom'])]),
            'voyageId' => old('voyage_id', $voyageId),
            'groupeId' => old('groupe_id', $groupeId),
            'devise' => old('devise', $fiche->devise),
            'nombrePersonnes' => old('nombre_personnes', $fiche->nombre_personnes),
            'entrees' => old('entrees', $entrees),
            'maximumEntrees' => \App\Models\FicheActivites::MAX_ENTREES,
            'maximumPersonnes' => \App\Models\FicheActivites::MAX_PERSONNES,
        ];
    @endphp

    <section class="dossiers-overview activites-page" aria-labelledby="activites-title">
        <header class="dossiers-heading activites-heading">
            <div class="flex items-center gap-3">
                <span class="material-symbols-rounded activites-heading-icon icon-accent-violet" aria-hidden="true">confirmation_number</span>
                <h1 id="activites-title">{{ $titre }}</h1>
            </div>
            <a class="button button-secondary" href="{{ $retour }}">{{ $fiche->exists ? 'Retour à la fiche' : 'Retour au tableau' }}</a>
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
            <p class="activites-muted">Créez un groupe dans un voyage pour y ajouter des activités.</p>
            <div><a class="button button-secondary" href="{{ route('groupes.create') }}">Créer un groupe</a></div>
        @else
            <script src="{{ asset('activites.js') }}"></script>
            <form class="activites-form" method="POST" action="{{ $fiche->exists ? route('activites.update', $fiche) : route('activites.store') }}" x-data="activitesForm(@js($configuration))" x-cloak>
                @csrf
                @if ($fiche->exists)
                    @method('PUT')
                @endif

                <section class="activites-section" aria-labelledby="activites-infos">
                    <h2 id="activites-infos">Informations générales</h2>
                    <div class="activites-fields">
                        <div class="field">
                            <label for="activites-voyage">Voyage <span aria-hidden="true">*</span></label>
                            <select id="activites-voyage" name="voyage_id" x-model="voyageId" @change="groupeId = ''" required>
                                <option value="">Sélectionner un voyage</option>
                                @foreach ($voyages as $voyage)
                                    <option value="{{ $voyage->id }}">{{ $voyage->nom }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="activites-groupe">Groupe <span aria-hidden="true">*</span></label>
                            <select id="activites-groupe" name="groupe_id" x-model="groupeId" :disabled="!voyageId" required>
                                <option value="" x-text="voyageId ? 'Sélectionner un groupe' : 'Choisissez d’abord un voyage'">Sélectionner un groupe</option>
                                <template x-for="groupe in groupesDuVoyage" :key="groupe.id">
                                    <option :value="groupe.id" x-text="groupe.nom"></option>
                                </template>
                            </select>
                        </div>
                        <div class="field">
                            <label for="activites-pays">Pays <span aria-hidden="true">*</span></label>
                            <input id="activites-pays" name="pays" type="text" value="{{ is_string(old('pays', $fiche->pays)) ? old('pays', $fiche->pays) : '' }}" maxlength="120" placeholder="Ex. Thaïlande" required>
                        </div>
                        <div class="field">
                            <label for="activites-categorie">Catégorie <span aria-hidden="true">*</span></label>
                            <select id="activites-categorie" name="categorie" required>
                                <option value="">Sélectionner une catégorie</option>
                                @foreach (\App\Models\FicheActivites::CATEGORIES as $categorie => $libelle)
                                    <option value="{{ $categorie }}" @selected(old('categorie', $fiche->categorie) === $categorie)>{{ $libelle }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="activites-personnes">Nombre de personnes <span aria-hidden="true">*</span></label>
                            <input id="activites-personnes" name="nombre_personnes" type="number" x-model="nombrePersonnes" min="1" max="{{ \App\Models\FicheActivites::MAX_PERSONNES }}" step="1" required>
                        </div>
                        <div class="field">
                            <label for="activites-devise">Devise <span aria-hidden="true">*</span></label>
                            <select id="activites-devise" name="devise" x-model="devise" required>
                                <option value="">Sélectionner une devise</option>
                                @foreach (\App\Models\FicheActivites::DEVISES as $devise)
                                    <option value="{{ $devise }}">{{ $devise }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </section>

                <section class="activites-section" aria-labelledby="activites-lignes">
                    <div class="activites-section-header">
                        <div>
                            <h2 id="activites-lignes">Liste des entrées et activités</h2>
                            <p class="activites-muted">Vous pouvez renseigner les prix par personne plus tard.</p>
                        </div>
                        <button type="button" class="button activites-primary" @click="ajouterEntree(true)" :disabled="entrees.length >= maximumEntrees">
                            <span class="material-symbols-rounded" aria-hidden="true">add</span> Ajouter
                        </button>
                    </div>
                    <div class="activites-lignes">
                        <div class="activites-ligne activites-ligne-header" aria-hidden="true">
                            <span>Nom de l’entrée</span><span>Prix initial / pers.</span><span>Prix final / pers.</span><span>Action</span>
                        </div>
                        <template x-for="(entree, index) in entrees" :key="entree.id">
                            <div class="activites-ligne">
                                <div class="field activites-nom">
                                    <label :for="'activites-nom-' + entree.id">Nom de l’entrée <span class="sr-only" x-text="index + 1"></span></label>
                                    <input :id="'activites-nom-' + entree.id" :name="`entrees[${index}][nom]`" type="text" x-model="entree.nom" placeholder="Nom de l’activité" maxlength="255" :required="aUnPrix(entree)">
                                </div>
                                <div class="field">
                                    <label :for="'activites-initial-' + entree.id">Prix initial / pers. <span class="sr-only" x-text="index + 1"></span></label>
                                    <input :id="'activites-initial-' + entree.id" :name="`entrees[${index}][prix_initial]`" type="text" inputmode="decimal" pattern="[0-9]{1,8}([.,][0-9]{1,2})?" maxlength="11" x-model="entree.prix_initial" placeholder="Initial">
                                </div>
                                <div class="field">
                                    <label :for="'activites-final-' + entree.id">Prix final / pers. <span class="sr-only" x-text="index + 1"></span></label>
                                    <input :id="'activites-final-' + entree.id" :name="`entrees[${index}][prix_final]`" type="text" inputmode="decimal" pattern="[0-9]{1,8}([.,][0-9]{1,2})?" maxlength="11" x-model="entree.prix_final" placeholder="Final">
                                </div>
                                <button type="button" class="icon-button activites-delete" @click="retirerEntree(entree.id)" :aria-label="`Retirer l’entrée ${entree.nom.trim() || index + 1}`" title="Retirer l’entrée">
                                    <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                </button>
                            </div>
                        </template>
                    </div>
                </section>

                <section class="activites-section" aria-labelledby="activites-calcul">
                    <div class="activites-section-header">
                        <h2 id="activites-calcul">Calcul automatique</h2>
                        <span class="activites-badge" x-text="effectif ? `${effectif} personne${effectif === 1 ? '' : 's'}` : 'Effectif à renseigner'"></span>
                    </div>
                    <div class="voyages-table-wrap" tabindex="0" role="region" aria-label="Calcul par activité">
                        <table class="voyages-table activites-table">
                            <thead><tr><th scope="col">Entrée</th><th scope="col" class="activites-montant">Total initial</th><th scope="col" class="activites-montant">Total final</th></tr></thead>
                            <tbody>
                                <template x-for="entree in entrees" :key="entree.id">
                                    <tr>
                                        <th scope="row" x-text="entree.nom.trim() || 'Sans nom'"></th>
                                        <td class="activites-montant" x-text="formater(totalEntree(entree.prix_initial))"></td>
                                        <td class="activites-montant" x-text="formater(totalEntree(entree.prix_final))"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="activites-fields" aria-live="polite">
                        <div class="activites-total">
                            <span>Prix total initial</span>
                            <strong x-text="formater(totalFiche('prix_initial'), 'En attente')"></strong>
                        </div>
                        <div class="activites-total">
                            <span>Prix total final</span>
                            <strong x-text="formater(totalFiche('prix_final'), 'En attente')"></strong>
                        </div>
                    </div>
                </section>

                <footer class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="button activites-primary">
                        <span class="material-symbols-rounded" aria-hidden="true">save</span>
                        {{ $fiche->exists ? 'Enregistrer les modifications' : 'Enregistrer' }}
                    </button>
                    <a class="button button-secondary" href="{{ $retour }}">Annuler</a>
                </footer>
            </form>
            <noscript><p class="activites-errors">Activez JavaScript pour gérer les lignes et calculer les prix.</p></noscript>
        @endif
    </section>
@endsection

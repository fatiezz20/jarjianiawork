@extends('layouts.index')

@section('content')
    <section class="dossiers-overview activites-page" aria-labelledby="activites-title">
        <header class="dossiers-heading activites-heading">
            <div class="flex items-center gap-3">
                <span class="material-symbols-rounded activites-heading-icon icon-accent-violet" aria-hidden="true">confirmation_number</span>
                <div>
                    <h1 id="activites-title">Entrées &amp; Activités</h1>
                    <p>Tickets, excursions et visites par voyage et groupe</p>
                </div>
            </div>
            <a class="button activites-primary" href="{{ route('activites.create', ['voyage_id' => $voyageId, 'groupe_id' => $groupeId]) }}">
                <span class="material-symbols-rounded" aria-hidden="true">add</span> Ajouter des activités
            </a>
        </header>

        @if (session('success'))
            <p class="voyages-flash" role="status">{{ session('success') }}</p>
        @endif

        <form class="activites-fields activites-filtres" method="GET" action="{{ route('activites.index') }}">
            <div class="field">
                <label for="activites-voyage">Voyage</label>
                <select id="activites-voyage" name="voyage_id" onchange="this.form.elements.groupe_id.disabled = true; this.form.requestSubmit()">
                    <option value="">Tous les voyages</option>
                    @foreach ($voyages as $voyage)
                        <option value="{{ $voyage->id }}" @selected($voyage->id === $voyageId)>{{ $voyage->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="activites-groupe">Groupe</label>
                <select id="activites-groupe" name="groupe_id" onchange="this.form.requestSubmit()" @disabled($groupes->isEmpty())>
                    <option value="">{{ $voyageId && $groupes->isEmpty() ? 'Aucun groupe pour ce voyage' : 'Tous les groupes' }}</option>
                    @foreach ($groupes as $groupe)
                        <option value="{{ $groupe->id }}" @selected($groupe->id === $groupeId)>{{ $groupe->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="activites-pays">Pays</label>
                <select id="activites-pays" name="pays" onchange="this.form.requestSubmit()" @disabled($paysDisponibles->isEmpty())>
                    <option value="">{{ $paysDisponibles->isEmpty() ? 'Aucun pays enregistré' : 'Tous les pays' }}</option>
                    @foreach ($paysDisponibles as $paysDisponible)
                        <option value="{{ $paysDisponible }}" @selected($paysDisponible === $pays)>{{ $paysDisponible }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button type="submit" class="button button-secondary">Filtrer</button></noscript>
        </form>

        <div class="voyages-table-wrap" tabindex="0" role="region" aria-label="Tableau des entrées et activités">
            <table class="voyages-table activites-table">
                <thead>
                    <tr>
                        <th scope="col">Pays / Catégorie</th>
                        <th scope="col">Groupe</th>
                        <th scope="col" class="activites-montant">Total initial</th>
                        <th scope="col" class="activites-montant">Total final</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fiches as $fiche)
                        @php($totaux = $fiche->totaux())
                        <tr>
                            <th scope="row">
                                {{ $fiche->pays }}
                                <small class="activites-muted block">{{ \App\Models\FicheActivites::CATEGORIES[$fiche->categorie] }}</small>
                            </th>
                            <td>{{ $fiche->groupe->nom }}</td>
                            @foreach ($totaux as $total)
                                <td class="activites-montant @if ($total === null) activites-muted @endif">{{ $fiche->formatMontant($total, 'En attente') }}</td>
                            @endforeach
                            <td>
                                <div class="voyages-row-actions">
                                    <a class="icon-button icon-accent-blue" href="{{ route('activites.show', $fiche) }}" aria-label="Voir la fiche · {{ $fiche->pays }}" title="Voir la fiche">
                                        <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                                    </a>
                                    <a class="icon-button icon-accent-teal" href="{{ route('activites.edit', $fiche) }}" aria-label="Modifier la fiche · {{ $fiche->pays }}" title="Modifier la fiche">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                    </a>
                                    <form method="POST" action="{{ route('activites.destroy', ['fiche' => $fiche, ...$filtres]) }}" onsubmit="return confirm('Supprimer cette fiche et toutes ses activités ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="icon-button activites-delete" aria-label="Supprimer la fiche · {{ $fiche->pays }}" title="Supprimer la fiche">
                                            <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="activites-muted">Aucune activité à afficher.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($fiches->hasPages())
            <nav class="activites-pagination" aria-label="Pagination des entrées et activités">
                <span class="activites-muted">Page {{ $fiches->currentPage() }} sur {{ $fiches->lastPage() }}</span>
                <div class="flex flex-wrap gap-2">
                    @if ($fiches->previousPageUrl())
                        <a class="button button-secondary" rel="prev" href="{{ $fiches->previousPageUrl() }}">Précédent</a>
                    @endif
                    @if ($fiches->nextPageUrl())
                        <a class="button button-secondary" rel="next" href="{{ $fiches->nextPageUrl() }}">Suivant</a>
                    @endif
                </div>
            </nav>
        @endif
    </section>
@endsection

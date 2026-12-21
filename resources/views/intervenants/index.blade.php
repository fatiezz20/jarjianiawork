@extends('layouts.index')

@section('content')
    <section class="dossiers-overview activites-page" aria-labelledby="intervenants-title">
        <header class="dossiers-heading activites-heading">
            <div class="flex items-center gap-3">
                <span class="material-symbols-rounded activites-heading-icon icon-accent-amber" aria-hidden="true">badge</span>
                <h1 id="intervenants-title">Guides &amp; Accompagnateurs</h1>
            </div>
            <a class="button activites-primary" href="{{ route('intervenants.create', ['voyage_id' => $voyageId, 'groupe_id' => $groupeId]) }}">
                <span class="material-symbols-rounded" aria-hidden="true">add</span> Ajouter un intervenant
            </a>
        </header>

        <form class="activites-fields" method="GET" action="{{ route('intervenants.index') }}">
            <div class="field">
                <label for="intervenants-voyage">Voyage</label>
                <select id="intervenants-voyage" name="voyage_id" onchange="this.form.elements.groupe_id.value = ''; this.form.requestSubmit()">
                    <option value="">Tous les voyages</option>
                    @foreach ($voyages as $voyage)
                        <option value="{{ $voyage->id }}" @selected($voyage->id === $voyageId)>{{ $voyage->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="intervenants-groupe">Groupe</label>
                <select id="intervenants-groupe" name="groupe_id" onchange="this.form.requestSubmit()" @disabled($groupes->isEmpty())>
                    <option value="">Tous les groupes</option>
                    @foreach ($groupes as $groupe)
                        <option value="{{ $groupe->id }}" @selected($groupe->id === $groupeId)>{{ $groupe->nom }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button type="submit" class="button button-secondary">Filtrer</button></noscript>
        </form>

        <div class="voyages-table-wrap" tabindex="0" role="region" aria-label="Tableau des intervenants">
            <table class="voyages-table activites-table">
                <thead>
                    <tr>
                        <th scope="col">Intervenant</th>
                        <th scope="col">Groupe</th>
                        <th scope="col">Pays</th>
                        <th scope="col">Dates</th>
                        <th scope="col" class="activites-montant">Coût total</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($intervenants as $intervenant)
                        <tr>
                            <th scope="row">{{ $intervenant->nom }}<small class="activites-muted block">{{ \App\Models\Intervenant::TYPES[$intervenant->type] }}</small></th>
                            <td>{{ $intervenant->groupe->nom }}</td>
                            <td>{{ $intervenant->pays }}</td>
                            <td>{{ $intervenant->date_debut->format('d/m/Y') }} – {{ $intervenant->date_fin->format('d/m/Y') }}</td>
                            <td class="activites-montant">{{ $intervenant->totalAffiche() }}</td>
                            <td>
                                <div class="voyages-row-actions">
                                    <a class="icon-button icon-accent-blue" href="{{ route('intervenants.show', $intervenant) }}" aria-label="Voir {{ $intervenant->nom }}" title="Voir">
                                        <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                                    </a>
                                    <a class="icon-button icon-accent-teal" href="{{ route('intervenants.edit', $intervenant) }}" aria-label="Modifier {{ $intervenant->nom }}" title="Modifier">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="activites-muted">Aucun intervenant à afficher.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($intervenants->hasPages())
            <nav class="activites-pagination" aria-label="Pagination des intervenants">
                <span class="activites-muted">Page {{ $intervenants->currentPage() }} sur {{ $intervenants->lastPage() }}</span>
                <div class="flex flex-wrap gap-2">
                    @if ($intervenants->previousPageUrl())
                        <a class="button button-secondary" rel="prev" href="{{ $intervenants->previousPageUrl() }}">Précédent</a>
                    @endif
                    @if ($intervenants->nextPageUrl())
                        <a class="button button-secondary" rel="next" href="{{ $intervenants->nextPageUrl() }}">Suivant</a>
                    @endif
                </div>
            </nav>
        @endif
    </section>
@endsection

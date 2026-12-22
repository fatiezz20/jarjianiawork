@extends('layouts.index')

@section('content')
    <section class="dossiers-overview activites-page" aria-labelledby="programmes-titre">
        <header class="dossiers-heading activites-heading">
            <div class="flex items-center gap-3">
                <span class="material-symbols-rounded activites-heading-icon icon-accent-blue" aria-hidden="true">event_note</span>
                <h1 id="programmes-titre">Programmes</h1>
            </div>
            @if (auth()->user()?->isAdmin() || auth()->user()?->isDestinationManager())
                <a class="button activites-primary" href="{{ route('programmes.edit') }}">
                    <span class="material-symbols-rounded" aria-hidden="true">add</span> Ajouter un programme
                </a>
            @endif
        </header>

        @if (session('success'))
            <p class="voyages-flash" role="status">{{ session('success') }}</p>
        @endif

        <div class="voyages-table-wrap" tabindex="0" role="region" aria-label="Tableau des programmes">
            <table class="voyages-table activites-table">
                <thead>
                    <tr>
                        <th scope="col">Titre</th>
                        <th scope="col">Voyage</th>
                        <th scope="col">Groupe</th>
                        <th scope="col">Période</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programmes as $groupe)
                        @php
                            $titre = $groupe->programme_titre ?: 'Programme de '.$groupe->voyage->nom;
                            ['debut' => $debut, 'fin' => $fin] = $periodes[$groupe->id];
                        @endphp
                        <tr>
                            <th scope="row">{{ $titre }}</th>
                            <td>{{ $groupe->voyage->nom }}</td>
                            <td>{{ $groupe->nom }}</td>
                            <td class="whitespace-nowrap">
                                <time datetime="{{ $debut->toDateString() }}">{{ $debut->format('d/m/Y') }}</time>
                                @if (! $debut->isSameDay($fin))
                                    –
                                    <time datetime="{{ $fin->toDateString() }}">{{ $fin->format('d/m/Y') }}</time>
                                @endif
                            </td>
                            <td>
                                <div class="voyages-row-actions">
                                    <a class="icon-button icon-accent-blue" href="{{ route('programmes.show', $groupe) }}" aria-label="Voir le programme · {{ $groupe->nom }}" title="Voir le programme">
                                        <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                                    </a>
                                    @if (auth()->user()?->isAdmin() || auth()->user()?->isDestinationManager())
                                        <a class="icon-button icon-accent-teal" href="{{ route('programmes.edit', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]) }}" aria-label="Modifier le programme · {{ $groupe->nom }}" title="Modifier le programme">
                                            <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="activites-muted">Aucun programme enregistré.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($programmes->hasPages())
            <nav class="activites-pagination" aria-label="Pagination des programmes">
                <span class="activites-muted">Page {{ $programmes->currentPage() }} sur {{ $programmes->lastPage() }}</span>
                <div class="flex flex-wrap gap-2">
                    @if ($programmes->previousPageUrl())
                        <a class="button button-secondary" rel="prev" href="{{ $programmes->previousPageUrl() }}">Précédent</a>
                    @endif
                    @if ($programmes->nextPageUrl())
                        <a class="button button-secondary" rel="next" href="{{ $programmes->nextPageUrl() }}">Suivant</a>
                    @endif
                </div>
            </nav>
        @endif
    </section>
@endsection

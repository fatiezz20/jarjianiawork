@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="dossiers-category-title">
        <header class="dossiers-heading">
            <div>
                <h1 id="dossiers-category-title">Dossiers — {{ $categoryLabel }}</h1>
                <p>Choisissez un dossier pour voir ses passagers.</p>
            </div>
            <div class="dossiers-page-actions">
                <a href="{{ route('dossiers.index', $filterParams) }}" class="button button-secondary">Catégories</a>
                @if (! auth()->user()?->isDestinationManager())
                    <a href="{{ route('dossiers.create') }}" class="button button-primary dossiers-new-button">
                        <span class="material-symbols-rounded" aria-hidden="true">add</span>
                        Nouveau
                    </a>
                @endif
            </div>
        </header>

        @if (session('success'))
            <p class="voyages-flash" role="status">{{ session('success') }}</p>
        @endif

        <section class="dossiers-results" aria-labelledby="dossiers-results-title">
            <header class="dossiers-categories-heading">
                <h2 id="dossiers-results-title">Liste — {{ $categoryLabel }}</h2>
                <p>{{ $dossiers->count() }} dossier(s)</p>
            </header>

            <form method="GET" action="{{ route('dossiers.category', ['categorie' => $categorie]) }}" class="dossiers-search">
                @foreach ($filterParams as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <label class="sr-only" for="dossiers-search-input">Rechercher un dossier</label>
                <input
                    id="dossiers-search-input"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Rechercher un dossier..."
                >
            </form>

            @forelse ($dossiers as $dossier)
                <a
                    href="{{ route('dossiers.show', array_merge(['dossier' => $dossier], $filterParams, $search !== '' ? ['q' => $search] : [])) }}"
                    class="dossiers-record"
                >
                    <span class="material-symbols-rounded dossiers-record-icon" aria-hidden="true">folder_open</span>
                    <span class="dossiers-record-copy">
                        <strong>{{ $dossier->nom_dossier }}</strong>
                        <span>{{ $dossier->reference }} · {{ $dossier->passagers_count }} passager{{ $dossier->passagers_count === 1 ? '' : 's' }}</span>
                        <small>{{ str_replace('_', ' ', ucfirst($dossier->statut)) }}</small>
                    </span>
                    <span class="material-symbols-rounded dossiers-record-arrow" aria-hidden="true">chevron_right</span>
                </a>
            @empty
                <div class="dossiers-empty-state">
                    <span class="material-symbols-rounded" aria-hidden="true">folder_off</span>
                    <strong>Aucun dossier dans cette catégorie</strong>
                    <span>Les dossiers correspondant aux filtres apparaîtront ici.</span>
                </div>
            @endforelse
        </section>
    </section>
@endsection

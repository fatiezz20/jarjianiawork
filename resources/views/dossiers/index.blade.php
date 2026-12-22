@extends('layouts.index')

@section('content')
    <section class="dossiers-dashboard" aria-labelledby="dossiers-title">
        <header class="dossiers-hero">
            <div>
                <h1 id="dossiers-title">Dossiers clients</h1>
                <p>Gestion des réservations et passagers</p>
            </div>
            @if (! auth()->user()?->isDestinationManager())
                <a href="{{ route('dossiers.create') }}" class="button button-primary dossiers-new-button">
                    <span class="material-symbols-rounded" aria-hidden="true">add</span>
                    Nouveau dossier
                </a>
            @endif
        </header>

        <form id="dossiers-filters" method="GET" action="{{ route('dossiers.index') }}" class="dossiers-filters" aria-label="Filtres">
            <div class="dossiers-filter">
                <label for="dossiers-voyage">
                    <span class="material-symbols-rounded icon-accent-blue" aria-hidden="true">flight_takeoff</span>
                    Voyage
                </label>
                <select id="dossiers-voyage" name="voyage_id">
                    <option value="">Tous les voyages</option>
                    @foreach ($voyages as $voyage)
                        <option value="{{ $voyage->id }}" @selected($voyageId === $voyage->id)>
                            {{ $voyage->nom }}@if (! auth()->user()?->isDestinationManager()) — {{ $voyage->destination }}@endif
                        </option>
                    @endforeach
                </select>
            </div>
            @if (! auth()->user()?->isDestinationManager())
                <div class="dossiers-filter">
                    <label for="dossiers-agence">
                        <span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">storefront</span>
                        Agence
                    </label>
                    <select id="dossiers-agence" name="agence_id">
                        <option value="">Toutes les agences</option>
                        @foreach ($agences as $agence)
                            <option value="{{ $agence->id }}" @selected($agenceId === $agence->id)>
                                {{ $agence->nom }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="dossiers-filter">
                <label for="dossiers-groupe">
                    <span class="material-symbols-rounded icon-accent-violet" aria-hidden="true">groups</span>
                    Groupe
                </label>
                <select id="dossiers-groupe" name="groupe_id">
                    <option value="">Tous les groupes</option>
                    @foreach ($groupes as $groupe)
                        <option value="{{ $groupe->id }}" @selected($groupeId === $groupe->id)>
                            {{ $groupe->nom }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>

        <section class="dossiers-categories" aria-labelledby="dossiers-categories-title">
            <header class="dossiers-categories-heading">
                <h2 id="dossiers-categories-title">Catégories de dossiers</h2>
                <p>{{ $totalDossiers }} dossier{{ $totalDossiers === 1 ? '' : 's' }} · {{ $totalPassagers }} passager{{ $totalPassagers === 1 ? '' : 's' }}</p>
            </header>

            <div class="dossiers-category-grid">
                @foreach ($categoryCounts as $type => $categoryData)
                    <a
                        href="{{ route('dossiers.category', array_merge(['categorie' => $type], $filterParams)) }}"
                        class="dossiers-category-card"
                    >
                        <div class="dossiers-category-top">
                            <span class="material-symbols-rounded dossiers-category-icon" data-category="{{ $type }}" aria-hidden="true">{{ $categoryData['icon'] }}</span>
                            <div class="dossiers-category-count">
                                <strong>{{ $categoryData['dossiers_count'] }}</strong>
                                <span>dossier{{ $categoryData['dossiers_count'] === 1 ? '' : 's' }}</span>
                            </div>
                        </div>
                        <div class="dossiers-category-bottom">
                            <div>
                                <h3>{{ $categoryData['label'] }}</h3>
                                <p>{{ $categoryData['passagers_count'] }} passager{{ $categoryData['passagers_count'] === 1 ? '' : 's' }}</p>
                            </div>
                            <span class="material-symbols-rounded dossiers-category-arrow" aria-hidden="true">arrow_forward</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    </section>

    <script>
        document.querySelector('#dossiers-filters').addEventListener('change', event => {
            if (event.target.id === 'dossiers-voyage') {
                const agenceFilter = document.querySelector('#dossiers-agence');
                if (agenceFilter) agenceFilter.value = '';
                document.querySelector('#dossiers-groupe').value = '';
            } else if (event.target.id === 'dossiers-agence') {
                document.querySelector('#dossiers-groupe').value = '';
            }

            event.currentTarget.requestSubmit();
        });
    </script>
@endsection

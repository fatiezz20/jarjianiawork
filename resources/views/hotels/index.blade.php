@extends('layouts.index')

@section('content')
    <section class="dossiers-dashboard" aria-labelledby="hotels-title">
        <header class="dossiers-hero">
            <div>
                <h1 id="hotels-title">Gestion des hôtels</h1>
                <p>Consultez les séjours et les tarifs par voyage, saison et période.</p>
            </div>
            <a class="button button-primary" href="{{ route('hotels.tarifs.create', array_intersect_key($filtres, ['voyage_id' => true, 'saison' => true])) }}">
                <span class="material-symbols-rounded" aria-hidden="true">add</span>
                Ajouter un hôtel
            </a>
        </header>

        <form method="GET" action="{{ route('hotels.index') }}" class="dossiers-filters hotels-filters" aria-label="Filtres des tarifs">
            <div class="dossiers-filter">
                <label for="filter-voyage"><span class="material-symbols-rounded icon-accent-blue" aria-hidden="true">flight_takeoff</span> Voyage</label>
                <select id="filter-voyage" name="voyage_id">
                    <option value="">Tous les voyages</option>
                    @foreach ($voyages as $voyage)
                        <option value="{{ $voyage->id }}" @selected(old('voyage_id', $filtres['voyage_id'] ?? null) === $voyage->id)>{{ $voyage->nom }}@if (! auth()->user()?->isDestinationManager()) — {{ $voyage->destination }}@endif</option>
                    @endforeach
                </select>
                @error('voyage_id') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="dossiers-filter">
                <label for="filter-saison"><span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">calendar_month</span> Saison</label>
                <select id="filter-saison" name="saison">
                    <option value="">Toutes les saisons</option>
                    @foreach (\App\Models\TarifHotel::SAISONS as $value => $label)
                        <option value="{{ $value }}" @selected(old('saison', $filtres['saison'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('saison') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="dossiers-filter">
                <label for="filter-debut">Valide à partir du</label>
                <input id="filter-debut" name="date_debut" type="date" value="{{ $filtres['date_debut'] ?? '' }}">
                @error('date_debut') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="dossiers-filter">
                <label for="filter-fin">Valide jusqu’au</label>
                <input id="filter-fin" name="date_fin" type="date" value="{{ $filtres['date_fin'] ?? '' }}">
                @error('date_fin') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="hotel-filter-actions">
                <button class="button button-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">filter_list</span> Filtrer</button>
                @if (array_filter($filtres) !== [])
                    <a class="button button-secondary" href="{{ route('hotels.index') }}">Réinitialiser</a>
                @endif
            </div>
        </form>

        @if (session('success'))
            <p class="voyages-flash" role="status">{{ session('success') }}</p>
        @endif

        @include('hotels.tarifs.table')
    </section>
@endsection

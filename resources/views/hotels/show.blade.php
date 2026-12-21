@extends('layouts.index')

@section('content')
    <section class="dossiers-dashboard" aria-labelledby="hotel-title">
        <header class="dossiers-hero">
            <div>
                <h1 id="hotel-title">{{ $hotel->nom }}</h1>
                <p>{{ $hotel->ville }}{{ $hotel->pays ? ' · '.$hotel->pays : '' }}{{ $hotel->etoiles ? ' · '.$hotel->etoiles.' ★' : '' }}</p>
            </div>
            <div class="hotels-actions">
                <a class="button button-secondary" href="{{ route('hotels.index') }}">Gestion des hôtels</a>
                <a class="button button-secondary" href="{{ route('hotels.edit', $hotel) }}">Modifier la fiche</a>
                <a class="button button-primary" href="{{ route('hotels.tarifs.create', ['hotel_id' => $hotel->id]) }}">Associer à un voyage</a>
            </div>
        </header>

        @if (session('success'))
            <p class="voyages-flash" role="status">{{ session('success') }}</p>
        @endif

        <section class="voyages-list-panel" aria-label="Séjours de l’hôtel">
            <header class="voyages-list-heading">
                <h2>Séjours</h2>
                @if ($hotel->google_maps_url)
                    <a class="voyage-program-link" href="{{ $hotel->google_maps_url }}" target="_blank" rel="noopener noreferrer">
                        <span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">location_on</span>
                        Ouvrir Google Maps
                    </a>
                @endif
            </header>
            @if ($hotel->notes)
                <p class="hotel-description">{{ $hotel->notes }}</p>
            @endif
            <div class="hotel-stays">
                @forelse ($sejours as $sejour)
                    <div class="hotel-stay">
                        <div>
                            <strong>{{ $sejour->voyage->nom }}</strong>
                            <small class="hotel-secondary">{{ $sejour->nombre_nuits }} nuit{{ $sejour->nombre_nuits === 1 ? '' : 's' }}</small>
                        </div>
                        <a class="button button-secondary" href="{{ route('hotels.tarifs.create', ['sejour' => $sejour->id]) }}">Ajouter une période</a>
                    </div>
                @empty
                    <p class="dossiers-document-upload-note">Aucun séjour associé à cet hôtel.</p>
                @endforelse
            </div>
        </section>

        @include('hotels.tarifs.table')
    </section>
@endsection

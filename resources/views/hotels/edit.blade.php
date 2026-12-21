@extends('layouts.index')

@section('content')
    <section class="dossiers-dashboard" aria-labelledby="edit-hotel-title">
        <header class="dossiers-hero">
            <div>
                <h1 id="edit-hotel-title">Modifier la fiche de l’hôtel</h1>
                <p>{{ $hotel->nom }} · {{ $hotel->ville }}</p>
            </div>
            <a class="button button-secondary" href="{{ route('hotels.show', $hotel) }}">Retour à la fiche</a>
        </header>

        <form class="voyages-list-panel voyages-form" method="POST" action="{{ route('hotels.update', $hotel) }}">
            @csrf
            @method('PUT')
            @include('hotels.hotel-fields', ['prefix' => '', 'hotel' => $hotel])
            <div class="voyages-form-actions">
                <button class="button button-primary" type="submit">Enregistrer</button>
                <a class="button button-secondary" href="{{ route('hotels.show', $hotel) }}">Annuler</a>
            </div>
        </form>

        <form method="POST" action="{{ route('hotels.destroy', $hotel) }}" onsubmit="return confirm('Archiver cet hôtel pour tous ses voyages ?')">
            @csrf
            @method('DELETE')
            <button class="button button-secondary hotel-archive" type="submit">
                <span class="material-symbols-rounded" aria-hidden="true">archive</span>
                Archiver l’hôtel
            </button>
        </form>
    </section>
@endsection

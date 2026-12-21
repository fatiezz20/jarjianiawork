@extends('layouts.index')

@section('content')
    <section class="dossiers-dashboard" aria-labelledby="create-tarif-title">
        <header class="dossiers-hero">
            <div>
                <h1 id="create-tarif-title">{{ $hotelId ? 'Ajouter une période tarifaire' : 'Ajouter un hôtel' }}</h1>
                <p>Associez un hôtel à un voyage et renseignez les tarifs de sa période de validité.</p>
            </div>
            <a class="button button-secondary" href="{{ route('hotels.index') }}">Retour aux hôtels</a>
        </header>

        @if ($voyages->isEmpty())
            <div class="voyages-list-panel dossiers-empty-state">
                <span class="material-symbols-rounded icon-accent-blue" aria-hidden="true">flight_takeoff</span>
                <strong>Créez un voyage pour y associer un hôtel.</strong>
                <a class="button button-primary" href="{{ route('voyages.create') }}">Ajouter un voyage</a>
            </div>
        @else
            @include('hotels.tarifs.form', [
                'action' => route('hotels.tarifs.store'),
                'method' => 'POST',
                'cancelUrl' => route('hotels.index'),
            ])
        @endif
    </section>
@endsection

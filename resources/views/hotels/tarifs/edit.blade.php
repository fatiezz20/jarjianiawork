@extends('layouts.index')

@section('content')
    <section class="dossiers-dashboard" aria-labelledby="edit-tarif-title">
        <header class="dossiers-hero">
            <div>
                <h1 id="edit-tarif-title">Modifier la période tarifaire</h1>
                <p>{{ $sejour->hotel->nom }} · {{ $sejour->voyage->nom }}</p>
            </div>
            <a class="button button-secondary" href="{{ route('hotels.show', $sejour->hotel) }}">Fiche de l’hôtel</a>
        </header>

        @include('hotels.tarifs.form', [
            'action' => route('hotels.tarifs.update', $tarif),
            'method' => 'PUT',
            'cancelUrl' => route('hotels.show', $sejour->hotel),
        ])
    </section>
@endsection

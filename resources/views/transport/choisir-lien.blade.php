@extends('transport.saisie-layout')

@section('title', 'Choisir une prestation · Transport')

@section('content')
    <header>
        <h1>Choisir une prestation</h1>
        <p>{{ $ligne['pays'] }} · {{ $groupe->voyage->nom }} · {{ $groupe->nom }}</p>
        <div class="transport-inline">
            <a class="button" href="{{ route('transport.index', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]) }}">Retour au tableau</a>
        </div>
    </header>

    <section class="transport-block-body" aria-label="Prestations disponibles">
        @foreach ($ligne['transports'] as $prestation)
            <article class="transport-block">
                <h2>{{ $prestation->transporteur?->nom ?? 'Transporteur à renseigner' }}</h2>
                <p>{{ $prestation->zones->map(fn ($zone) => $zone->ville ? $zone->ville.' ('.$zone->pays.')' : $zone->pays)->join(', ') }}</p>
                <p>{{ $prestation->date_debut->format('d/m/Y') }} au {{ $prestation->date_fin->format('d/m/Y') }}</p>
                <div class="transport-inline">
                    <a class="button button-primary" href="{{ route('transport.lien.edit', $prestation) }}">Ouvrir la saisie du tarif</a>
                </div>
            </article>
        @endforeach
    </section>
@endsection

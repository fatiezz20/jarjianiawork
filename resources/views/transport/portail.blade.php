@extends('transport.saisie-layout')

@section('title', 'Circuit et devis')

@section('content')
    <header>
        <h1>Circuit et devis de transport</h1>
        <p>{{ $transport->groupe->voyage->nom }} · {{ $transport->groupe->nom }}</p>
        <div class="transport-inline">
            <a class="button" href="{{ route('transport.portail.pdf', $token, absolute: false) }}">Télécharger le circuit PDF</a>
            @if ($etat['source'])
                <a class="button" href="{{ route('transport.portail.pdf', [$token, 'version' => $etat['source']->id], absolute: false) }}">Télécharger le devis PDF</a>
            @endif
        </div>
    </header>

    @include('transport.alerts')

    <section class="transport-block" aria-labelledby="portail-devis-titre">
        <h2 id="portail-devis-titre">{{ \App\Models\TransportDevis::TYPES[$etat['type']] }}</h2>
        @if ($etat['initialAccepte'])
            <div>
                <a class="button" href="{{ route('transport.portail.show', [$token, 'type' => $etat['type'] === 'initial' ? 'complementaire' : 'initial'], absolute: false) }}">
                    {{ $etat['type'] === 'initial' ? 'Proposer des prix pour les EXTRAS' : 'Réviser le devis initial' }}
                </a>
            </div>
        @endif
        @include('transport.devis-form', ['action' => route('transport.portail.update', $token, absolute: false)])
    </section>
@endsection

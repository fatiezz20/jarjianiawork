@extends('transport.saisie-layout')

@section('title', 'Saisie du devis transport')

@section('content')
    <header>
        <h1>Saisie du devis transport</h1>
        <dl class="transport-selects transport-quote-context" aria-label="Informations de la prestation">
            <div><dt>Voyage</dt><dd>{{ $transport->groupe->voyage->nom }}</dd></div>
            <div><dt>Groupe</dt><dd>{{ $transport->groupe->nom }}</dd></div>
        </dl>
    </header>

    @include('transport.alerts')

    @unless (isset($token))
        <details class="transport-block" @if ($urlPartage || $errors->has('duree')) open @endif>
            <summary>Partager avec le transporteur</summary>
            <div class="transport-block-body">
                @if ($urlPartage)
                    <label class="field">Copier le lien du transporteur
                        <input type="url" value="{{ $urlPartage }}" readonly onfocus="this.select()">
                    </label>
                @endif
                @if (blank(config('services.transport.portal_url')))
                    <p class="transport-muted">Configurez l’adresse publique du portail pour générer un lien externe.</p>
                @endif
                <form class="transport-block-body" method="POST" action="{{ route('transport.liens.store', $transport) }}">
                    @csrf
                    <input type="hidden" name="saisie_tarifs" value="1">
                    <label class="field transport-partage-duree">Validité (jours)
                        <input type="number" name="duree" value="{{ old('duree', 14) }}" min="1" max="90" required>
                    </label>
                    <div><button type="submit" class="button button-secondary">Générer un lien</button></div>
                </form>
            </div>
        </details>
    @endunless

    <section class="transport-block" aria-labelledby="saisie-devis-titre">
        <h2 id="saisie-devis-titre">Devis initial</h2>
        @include('transport.devis-form', [
            'saisieParLien' => true,
            'action' => isset($token)
                ? route('transport.portail.update', $token, absolute: false)
                : route('transport.lien.update', $transport),
        ])
    </section>
@endsection

@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="dossier-edit-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">Modifier le dossier</p>
                <h1 id="dossier-edit-title">{{ $dossier->nom_dossier }}</h1>
                <p>{{ $dossier->reference }}</p>
            </div>
            <a href="{{ route('dossiers.show', $dossier) }}" class="button button-secondary">Retour au dossier</a>
        </header>

        @if ($groupesAgences->isEmpty())
            <div class="dossiers-empty-state">
                <strong>Aucun groupe associé à une agence</strong>
                <span>Associez un groupe à une agence avant de modifier ce dossier.</span>
                <a href="{{ route('groupes.create') }}" class="button button-primary">Ajouter un groupe</a>
            </div>
        @else
            @include('dossiers.form', [
                'action' => route('dossiers.update', $dossier),
                'cancelUrl' => route('dossiers.show', $dossier),
                'method' => 'PUT',
                'submitLabel' => 'Enregistrer les modifications',
            ])
        @endif
    </section>
@endsection

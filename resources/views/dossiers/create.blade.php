@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="dossier-create-title">
        <header class="dossiers-heading">
            <div>
                <h1 id="dossier-create-title">Ajouter un dossier</h1>
                <p>Créez un dossier, puis ajoutez-y ses passagers.</p>
            </div>
            <a href="{{ route('dossiers.index') }}" class="button button-secondary">Retour</a>
        </header>

        @if ($groupesAgences->isEmpty())
            <div class="dossiers-empty-state">
                <span class="material-symbols-rounded" aria-hidden="true">groups</span>
                <strong>Aucun groupe associé à une agence</strong>
                <span>Créez d’abord un groupe et associez-le à une agence pour créer un dossier.</span>
                <a href="{{ route('groupes.create') }}" class="button button-primary">Ajouter un groupe</a>
            </div>
        @else
                    @include('dossiers.form', [
                        'action' => route('dossiers.store'),
                        'cancelUrl' => route('dossiers.index'),
                        'method' => 'POST',
                        'submitLabel' => 'Créer le dossier',
                    ])
        @endif
    </section>
@endsection

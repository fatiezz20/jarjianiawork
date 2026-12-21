@extends('layouts.index')

@section('content')
    <section class="dossiers-overview transport-preview transport-create" aria-labelledby="transport-create-title">
        <header class="dossiers-heading transport-create-header">
            <div class="inline-flex items-center gap-3">
                <span class="material-symbols-rounded transport-create-icon" aria-hidden="true">directions_bus</span>
                <h1 id="transport-create-title">Ajouter Transport</h1>
            </div>
            <a class="button button-secondary" href="{{ route('transport.index', ['voyage_id' => $voyage?->id, 'groupe_id' => $groupe?->id]) }}">Retour au tableau</a>
        </header>

        @include('transport.alerts')
        @if ($voyages->isEmpty())
            <p>Créez un voyage et un groupe pour enregistrer une prestation.</p>
            <div><a class="button button-primary" href="{{ route('voyages.create') }}">Ajouter un voyage</a></div>
        @else
            @include('transport.form', ['estEdition' => false])
        @endif
    </section>
@endsection

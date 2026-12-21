@extends('layouts.index')

@section('content')
    <section class="voyages-page-heading" aria-labelledby="agence-create-title">
        <div>
            <p class="eyebrow">ORGANISATION</p>
            <h1 id="agence-create-title">Ajouter une agence</h1>
            <p class="page-subtitle">Renseignez les informations de l’agence.</p>
        </div>
    </section>

    <section class="voyages-list-panel voyages-form-panel" aria-labelledby="agence-form-title">
        <div class="voyages-list-heading">
            <h2 id="agence-form-title">Informations de l’agence</h2>
        </div>

        @include('agences.form', [
            'action' => route('agences.store'),
            'method' => 'POST',
            'submitLabel' => 'Ajouter l’agence',
            'agence' => $agence,
        ])
    </section>
@endsection

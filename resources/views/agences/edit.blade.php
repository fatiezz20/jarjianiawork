@extends('layouts.index')

@section('content')
    <section class="voyages-page-heading" aria-labelledby="agence-edit-title">
        <div>
            <p class="eyebrow">ORGANISATION</p>
            <h1 id="agence-edit-title">Modifier une agence</h1>
            <p class="page-subtitle">Modifiez les informations de {{ $agence->nom }}.</p>
        </div>
    </section>

    <section class="voyages-list-panel voyages-form-panel" aria-labelledby="agence-form-title">
        <div class="voyages-list-heading">
            <h2 id="agence-form-title">Informations de l’agence</h2>
        </div>

        @include('agences.form', [
            'action' => route('agences.update', $agence),
            'method' => 'PUT',
            'submitLabel' => 'Enregistrer les modifications',
            'agence' => $agence,
        ])
    </section>
@endsection

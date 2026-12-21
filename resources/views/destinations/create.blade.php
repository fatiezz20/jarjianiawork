@extends('layouts.index')

@section('content')
    <section class="voyages-page-heading" aria-labelledby="destination-create-title">
        <div>
            <p class="eyebrow">ORGANISATION</p>
            <h1 id="destination-create-title">Ajouter une destination</h1>
            <p class="page-subtitle">Créez une catégorie pour séparer les voyages.</p>
        </div>
    </section>

    <section class="voyages-list-panel voyages-form-panel" aria-labelledby="destination-form-title">
        <div class="voyages-list-heading">
            <h2 id="destination-form-title">Informations de la destination</h2>
        </div>

        @include('destinations.form', [
            'action' => route('destinations.store'),
            'method' => 'POST',
            'submitLabel' => 'Ajouter la destination',
            'destination' => $destination,
        ])
    </section>
@endsection

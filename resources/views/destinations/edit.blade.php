@extends('layouts.index')

@section('content')
    <section class="voyages-page-heading" aria-labelledby="destination-edit-title">
        <div>
            <p class="eyebrow">ORGANISATION</p>
            <h1 id="destination-edit-title">Modifier la destination</h1>
            <p class="page-subtitle">Modifiez les informations de {{ $destination->nom }}.</p>
        </div>
    </section>

    <section class="voyages-list-panel voyages-form-panel" aria-labelledby="destination-form-title">
        <div class="voyages-list-heading">
            <h2 id="destination-form-title">Informations de la destination</h2>
        </div>

        @include('destinations.form', [
            'action' => route('destinations.update', $destination),
            'method' => 'PUT',
            'submitLabel' => 'Enregistrer les modifications',
            'destination' => $destination,
        ])
    </section>
@endsection

@extends('layouts.index')

@section('content')
    <section class="voyages-page-heading" aria-labelledby="voyage-edit-title">
        <div>
            <p class="eyebrow">ORGANISATION</p>
            <h1 id="voyage-edit-title">Modifier le voyage</h1>
            <p class="page-subtitle">{{ $voyage->nom }}</p>
        </div>
    </section>

    <section class="voyages-list-panel voyages-form-panel" aria-labelledby="voyage-form-title">
        <div class="voyages-list-heading">
            <h2 id="voyage-form-title">Informations du voyage</h2>
        </div>

        @include('voyages.form', [
            'action' => route('voyages.update', $voyage),
            'method' => 'PUT',
            'submitLabel' => 'Enregistrer les modifications',
            'voyage' => $voyage,
        ])
    </section>
@endsection

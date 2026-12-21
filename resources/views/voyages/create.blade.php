@extends('layouts.index')

@section('content')
    <section class="voyages-page-heading" aria-labelledby="voyage-create-title">
        <div>
            <p class="eyebrow">ORGANISATION</p>
            <h1 id="voyage-create-title">Ajouter un voyage</h1>
            <p class="page-subtitle">Renseignez les informations du nouveau voyage.</p>
        </div>
    </section>

    <section class="voyages-list-panel voyages-form-panel" aria-labelledby="voyage-form-title">
        <div class="voyages-list-heading">
            <h2 id="voyage-form-title">Informations du voyage</h2>
        </div>

        @include('voyages.form', [
            'action' => route('voyages.store'),
            'method' => 'POST',
            'submitLabel' => 'Ajouter le voyage',
            'voyage' => $voyage,
        ])
    </section>
@endsection
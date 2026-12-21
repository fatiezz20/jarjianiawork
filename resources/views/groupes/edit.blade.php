@extends('layouts.index')

@section('content')
    <section class="voyages-page-heading" aria-labelledby="groupe-edit-title">
        <div>
            <p class="eyebrow">ORGANISATION</p>
            <h1 id="groupe-edit-title">Modifier le groupe</h1>
            <p class="page-subtitle">{{ $groupe->nom }}</p>
        </div>
    </section>

    <section class="voyages-list-panel voyages-form-panel" aria-labelledby="groupe-form-title">
        <div class="voyages-list-heading">
            <h2 id="groupe-form-title">Informations du groupe</h2>
        </div>

        @if ($voyages->isEmpty())
            <div class="voyages-form">
                <p class="voyages-field-error" role="alert">Créez d’abord un voyage avant de modifier un groupe.</p>
                <div class="voyages-form-actions">
                    <a href="{{ route('voyages.create') }}" class="button button-primary">Ajouter un voyage</a>
                    <a href="{{ route('groupes.index') }}" class="button button-secondary">Retour aux groupes</a>
                </div>
            </div>
        @elseif ($agences->isEmpty())
            <div class="voyages-form">
                <p class="voyages-field-error" role="alert">Ajoutez d’abord une agence avant de modifier un groupe.</p>
                <div class="voyages-form-actions">
                    <a href="{{ route('agences.create') }}" class="button button-primary">Ajouter une agence</a>
                    <a href="{{ route('groupes.index') }}" class="button button-secondary">Retour aux groupes</a>
                </div>
            </div>
        @else
            @include('groupes.form', [
                'action' => route('groupes.update', $groupe),
                'method' => 'PUT',
                'submitLabel' => 'Enregistrer les modifications',
                'selectedAgenceIds' => $agenceIds,
            ])
        @endif
    </section>
@endsection

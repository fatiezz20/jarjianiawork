@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="passager-edit-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">{{ $dossier->nom_dossier }} · {{ $dossier->reference }}</p>
                <h1 id="passager-edit-title">Modifier le passager</h1>
                <p>{{ $passager->prenom }} {{ $passager->nom }}</p>
            </div>
            <a href="{{ route('dossiers.show', $dossier) }}" class="button button-secondary">Retour au dossier</a>
        </header>

        <form method="POST" enctype="multipart/form-data" action="{{ route('dossiers.passagers.update', [$dossier, $passager]) }}" class="voyages-form dossiers-passenger-form">
            @csrf
            @method('PUT')

            <div class="voyages-form-grid">
                <div class="field">
                    <label for="passager-prenom">Prénom</label>
                    <input id="passager-prenom" name="prenom" type="text" value="{{ old('prenom', $passager->prenom) }}" maxlength="255" required>
                    @error('prenom')
                        <span class="voyages-field-error">{{ $message }}</span>
                    @enderror
                </div>
                <div class="field">
                    <label for="passager-nom">Nom</label>
                    <input id="passager-nom" name="nom" type="text" value="{{ old('nom', $passager->nom) }}" maxlength="255" required>
                    @error('nom')
                        <span class="voyages-field-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            @if ($documentsEnabled)
                @include('dossiers.passagers.document-fields')
            @endif

            <div class="voyages-form-actions">
                <button type="submit" class="button button-primary">
                    <span class="material-symbols-rounded" aria-hidden="true">save</span>
                    Enregistrer les modifications
                </button>
                <a href="{{ route('dossiers.show', $dossier) }}" class="button button-secondary">Annuler</a>
            </div>
        </form>
    </section>
@endsection

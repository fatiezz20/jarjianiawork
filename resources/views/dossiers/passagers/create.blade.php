@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="passager-create-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">{{ $dossier->nom_dossier }}</p>
                <h1 id="passager-create-title">Ajouter un passager</h1>
                <p>{{ $dossier->reference }}</p>
            </div>
            <a href="{{ route('dossiers.show', $dossier) }}" class="button button-secondary">Retour au dossier</a>
        </header>

        <form method="POST" enctype="multipart/form-data" action="{{ route('dossiers.passagers.store', $dossier) }}" class="voyages-form dossiers-passenger-form">
            @csrf
            <div class="voyages-form-grid">
                <div class="field">
                    <label for="passager-prenom">Prénom</label>
                    <input id="passager-prenom" name="prenom" type="text" value="{{ old('prenom') }}" maxlength="255" required>
                    @error('prenom')
                        <span class="voyages-field-error">{{ $message }}</span>
                    @enderror
                </div>
                <div class="field">
                    <label for="passager-nom">Nom</label>
                    <input id="passager-nom" name="nom" type="text" value="{{ old('nom') }}" maxlength="255" required>
                    @error('nom')
                        <span class="voyages-field-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            @if ($documentsEnabled)
                @include('dossiers.passagers.document-fields', ['documents' => collect(), 'passager' => null])
            @else
                <p class="dossiers-document-upload-note" role="note">La gestion des documents est disponible uniquement en environnement local ou de test.</p>
            @endif
            <div class="voyages-form-actions">
                <button type="submit" class="button button-primary">
                    <span class="material-symbols-rounded" aria-hidden="true">person_add</span>
                    Ajouter le passager
                </button>
            </div>
        </form>
    </section>
@endsection

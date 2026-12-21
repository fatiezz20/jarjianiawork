@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="document-preview-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">Document du passager</p>
                <h1 id="document-preview-title">{{ $label }}</h1>
            </div>
            <div class="dossiers-document-actions">
                <a href="{{ $backUrl }}" class="button button-secondary">Retour au dossier</a>
                <a href="{{ $downloadUrl }}" class="button button-primary">
                    <span class="material-symbols-rounded" aria-hidden="true">download</span>
                    Télécharger
                </a>
            </div>
        </header>

        <div class="dossiers-document-preview">
            @if (str_starts_with($document->mime_type, 'image/'))
                <img src="{{ $fileUrl }}" alt="Aperçu du document : {{ $label }}">
            @else
                <iframe src="{{ $fileUrl }}" title="Aperçu du document : {{ $label }}"></iframe>
            @endif
        </div>
    </section>
@endsection

@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="dossier-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">{{ $categoryLabel }}</p>
                <h1 id="dossier-title">{{ $dossier->nom_dossier }}</h1>
                <p>{{ $dossier->reference }} · {{ str_replace('_', ' ', ucfirst($dossier->statut)) }}</p>
            </div>
            <div class="dossiers-page-actions">
                @if (! auth()->user()?->isDestinationManager())
                    <a href="{{ route('dossiers.edit', $dossier) }}" class="voyage-action voyage-action-edit" aria-label="Modifier le dossier" title="Modifier le dossier">
                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                    </a>
                    <form method="POST" action="{{ route('dossiers.destroy', $dossier) }}" onsubmit="return confirm('Supprimer ce dossier, tous ses passagers et leurs documents ?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="voyage-action voyage-action-delete" aria-label="Supprimer le dossier" title="Supprimer le dossier">
                            <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                        </button>
                    </form>
                @endif
                <a href="{{ $backUrl }}" class="button button-secondary">Retour à la liste</a>
            </div>
        </header>

        <section class="dossiers-passengers" aria-labelledby="dossiers-passengers-title">
            <header class="dossiers-categories-heading">
                <h2 id="dossiers-passengers-title">Passagers — {{ $dossier->nom_dossier }}</h2>
                <div class="dossiers-passenger-heading-actions">
                    <span class="dossiers-passenger-count">
                        {{ $dossier->passagers->count() }} passager{{ $dossier->passagers->count() === 1 ? '' : 's' }}
                    </span>
                    @if (! auth()->user()?->isDestinationManager())
                        <a href="{{ route('dossiers.passagers.create', $dossier) }}" class="button button-primary">
                            <span class="material-symbols-rounded" aria-hidden="true">person_add</span>
                            Ajouter un passager
                        </a>
                    @endif
                </div>
            </header>

            @if (session('success'))
                <p class="voyages-flash" role="status">{{ session('success') }}</p>
            @endif

            @forelse ($dossier->passagers as $passager)
                <div class="dossiers-passenger-row">
                    <details class="dossiers-passenger-card" @if ($loop->first) open @endif>
                        <summary class="dossiers-passenger-summary">
                            <span class="dossiers-passenger-name">
                                <span class="material-symbols-rounded" aria-hidden="true">person</span>
                                <strong>{{ $passager->prenom }} {{ $passager->nom }}</strong>
                            </span>
                            @if ($documentsEnabled)
                                <span class="dossiers-document-badges" aria-label="Documents principaux">
                                    @foreach (['passeport' => 'badge', 'visa' => 'description', 'photo' => 'photo_camera'] as $type => $icon)
                                        @php
                                            $document = $passager->documents->firstWhere('type_document', $type);
                                        @endphp
                                        @if ($document)
                                            <a class="dossiers-document-badge is-available"
                                                href="{{ route('passager-documents.preview', [$passager, $document]) }}"
                                                aria-label="Aperçu : {{ $documentTypes[$type] }}"
                                                title="{{ $documentTypes[$type] }}">
                                                <span class="material-symbols-rounded" aria-hidden="true">{{ $icon }}</span>
                                            </a>
                                        @else
                                            <span class="dossiers-document-badge is-pending"
                                                aria-label="{{ $documentTypes[$type] }} : à ajouter"
                                                title="{{ $documentTypes[$type] }} — à ajouter">
                                                <span class="material-symbols-rounded" aria-hidden="true">{{ $icon }}</span>
                                            </span>
                                        @endif
                                    @endforeach
                                </span>
                            @endif
                            <span class="material-symbols-rounded dossiers-passenger-chevron" aria-hidden="true">expand_more</span>
                        </summary>
                        @if ($documentsEnabled)
                            <div class="dossiers-passenger-documents">
                                <h3>Documents supplémentaires</h3>
                                @forelse ($passager->documents->whereIn('type_document', array_keys($additionalDocumentTypes)) as $document)
                                    <a class="dossiers-document-row"
                                        href="{{ route('passager-documents.preview', [$passager, $document]) }}">
                                        <span>
                                            <span class="material-symbols-rounded" aria-hidden="true">description</span>
                                            {{ $documentTypes[$document->type_document] }}
                                        </span>
                                        <span class="dossiers-document-available">Voir le document</span>
                                    </a>
                                @empty
                                    <p class="dossiers-document-pending">Aucun document supplémentaire ajouté.</p>
                                @endforelse
                            </div>
                        @endif
                    </details>
                    @if (! auth()->user()?->isDestinationManager())
                        <div class="dossiers-passenger-actions" aria-label="Actions pour {{ $passager->prenom }} {{ $passager->nom }}">
                            <a href="{{ route('dossiers.passagers.edit', [$dossier, $passager]) }}" class="voyage-action voyage-action-edit" aria-label="Modifier {{ $passager->prenom }} {{ $passager->nom }}" title="Modifier le passager">
                                <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                            </a>
                            <form method="POST" action="{{ route('dossiers.passagers.destroy', [$dossier, $passager]) }}" onsubmit="return confirm('Supprimer ce passager et ses documents ?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="voyage-action voyage-action-delete" aria-label="Supprimer {{ $passager->prenom }} {{ $passager->nom }}" title="Supprimer le passager">
                                    <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="dossiers-empty-state">
                    <span class="material-symbols-rounded" aria-hidden="true">person_off</span>
                    <strong>Aucun passager enregistré</strong>
                    <span>Ce dossier ne contient pas encore de passagers.</span>
                </div>
            @endforelse

        </section>
    </section>
@endsection

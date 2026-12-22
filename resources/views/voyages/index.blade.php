@extends('layouts.index')
@section('content')
                    <section class="voyages-page-heading" aria-labelledby="voyages-title">
                        <div>
                            <p class="eyebrow">ORGANISATION</p>
                            <h1 id="voyages-title">Voyages</h1>
                            <p class="page-subtitle">Consultez les voyages et leurs informations principales.</p>
                        </div>
                        @if (! auth()->user()?->isDestinationManager())
                            <a href="{{ route('voyages.create') }}" class="button button-primary voyages-add-button">
                                <span class="material-symbols-rounded" aria-hidden="true">add</span>
                                <span>Ajouter un voyage</span>
                            </a>
                        @endif
                    </section>

                    @if (session('success'))
                        <p class="voyages-flash" role="status">{{ session('success') }}</p>
                    @endif

                    <section class="voyages-list-panel" aria-labelledby="voyages-list-title">
                        <div class="voyages-list-heading">
                            <div>
                                <h2 id="voyages-list-title">Liste des voyages</h2>
                                <p>{{ $voyages->count() }} voyage{{ $voyages->count() === 1 ? '' : 's' }}</p>
                            </div>
                        </div>

                        @if (! auth()->user()?->isDestinationManager())
                            <form method="GET" action="{{ route('voyages.index') }}" class="dossiers-search" style="margin: 12px 16px;">
                                <label for="voyage-destination-filter">Destination</label>
                                <select id="voyage-destination-filter" name="destination_id" onchange="this.form.submit()">
                                    <option value="">Toutes les destinations</option>
                                    @foreach ($destinations as $destination)
                                        <option value="{{ $destination->id }}" @selected((string) $destinationId === (string) $destination->id)>
                                            {{ $destination->nom }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        @endif

                        <div class="voyages-table-wrap">
                            <table class="voyages-table">
                                <caption class="sr-only">Voyages enregistrés</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Nom</th>
                                        @if (! auth()->user()?->isDestinationManager())
                                            <th scope="col">Destination</th>
                                        @endif
                                        <th scope="col">Durée</th>
                                        <th scope="col">Statut</th>
                                        <th scope="col">Créé le</th>
                                        <th scope="col">Programme</th>
                                        @if (! auth()->user()?->isDestinationManager())
                                            <th scope="col">Actions</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($voyages as $voyage)
                                        <tr>
                                            <td class="voyages-name">{{ $voyage->nom }}</td>
                                            @if (! auth()->user()?->isDestinationManager())
                                                <td>{{ $voyage->destinationRelation?->nom ?? $voyage->destination }}</td>
                                            @endif
                                            <td>{{ $voyage->duree_jours }} jour{{ $voyage->duree_jours === 1 ? '' : 's' }}</td>
                                            <td><span class="voyages-status" data-status="{{ $voyage->statut }}">{{ $voyage->statut }}</span></td>
                                            <td>{{ $voyage->created_at?->format('d/m/Y') }}</td>
                                            <td>
                                                @if ($voyage->programme_pdf_path)
                                                    <a class="voyage-program-link" href="{{ route('voyages.programme', $voyage) }}" target="_blank" rel="noopener" aria-label="Ouvrir le programme PDF de {{ $voyage->nom }}" title="Ouvrir le programme PDF">
                                                        <span class="material-symbols-rounded" aria-hidden="true">picture_as_pdf</span>
                                                        Voir le PDF
                                                    </a>
                                                @else
                                                    <span aria-label="Aucun programme PDF">—</span>
                                                @endif
                                            </td>
                                            @if (! auth()->user()?->isDestinationManager())
                                                <td>
                                                    <div class="voyages-row-actions">
                                                        <a href="{{ route('voyages.edit', $voyage) }}" class="voyage-action voyage-action-edit" aria-label="Modifier {{ $voyage->nom }}" title="Modifier">
                                                            <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                                        </a>
                                                        <form method="POST" action="{{ route('voyages.destroy', $voyage) }}" onsubmit="return confirm('Confirmer la suppression de ce voyage ?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="voyage-action voyage-action-delete" aria-label="Supprimer {{ $voyage->nom }}" title="Supprimer">
                                                                <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ auth()->user()?->isDestinationManager() ? 5 : 7 }}">
                                                <div class="voyages-empty-state">
                                                    <span class="voyages-empty-icon" aria-hidden="true">
                                                        <svg viewBox="0 0 24 24" class="icon"><path d="m3 11 18-8-7 18-3-7-8-3Z"/><path d="m11 14 5-5"/></svg>
                                                    </span>
                                                    <strong>Aucun voyage pour le moment</strong>
                                                    <span>Les voyages enregistrés apparaîtront ici.</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        
                    </section>
@endsection

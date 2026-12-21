@extends('layouts.index')

@section('content')
    <section class="voyages-page-heading" aria-labelledby="destinations-title">
        <div>
            <p class="eyebrow">ORGANISATION</p>
            <h1 id="destinations-title">Destinations</h1>
            <p class="page-subtitle">Gérez les catégories utilisées pour classer les voyages.</p>
        </div>
        <a href="{{ route('destinations.create') }}" class="button button-primary voyages-add-button">
            <span class="material-symbols-rounded" aria-hidden="true">add</span>
            <span>Ajouter une destination</span>
        </a>
    </section>

    @if (session('success'))
        <p class="voyages-flash" role="status">{{ session('success') }}</p>
    @endif

    <section class="voyages-list-panel" aria-labelledby="destinations-list-title">
        <div class="voyages-list-heading">
            <div>
                <h2 id="destinations-list-title">Liste des destinations</h2>
                <p>{{ $destinations->count() }} destination{{ $destinations->count() === 1 ? '' : 's' }}</p>
            </div>
        </div>

        <div class="voyages-table-wrap">
            <table class="voyages-table">
                <caption class="sr-only">Destinations des voyages</caption>
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Slug</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($destinations as $destination)
                        <tr>
                            <td class="voyages-name">{{ $destination->nom }}</td>
                            <td>{{ $destination->slug }}</td>
                            <td>
                                <div class="voyages-row-actions">
                                    <a href="{{ route('destinations.edit', $destination) }}" class="voyage-action voyage-action-edit" aria-label="Modifier {{ $destination->nom }}" title="Modifier">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                    </a>
                                    <form method="POST" action="{{ route('destinations.destroy', $destination) }}" onsubmit="return confirm('Confirmer la suppression de cette destination ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="voyage-action voyage-action-delete" aria-label="Supprimer {{ $destination->nom }}" title="Supprimer">
                                            <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                <div class="voyages-empty-state">
                                    <strong>Aucune destination enregistrée</strong>
                                    <span>Les destinations ajoutées apparaîtront ici.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

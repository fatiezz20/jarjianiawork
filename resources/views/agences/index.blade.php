@extends('layouts.index')
@section('content')
                    <section class="voyages-page-heading" aria-labelledby="agences-title">
                        <div>
                            <p class="eyebrow">ORGANISATION</p>
                            <h1 id="agences-title">Agences</h1>
                            <p class="page-subtitle">Consultez les agences enregistrées.</p>
                        </div>
                        <a href="{{ route('agences.create') }}" class="button button-primary voyages-add-button">
                            <span class="material-symbols-rounded" aria-hidden="true">add</span>
                            <span>Ajouter une agence</span>
                        </a>
                    </section>

                    @if (session('success'))
                        <p class="voyages-flash" role="status">{{ session('success') }}</p>
                    @endif

                    <section class="voyages-list-panel" aria-labelledby="agences-list-title">
                        <div class="voyages-list-heading">
                            <div>
                                <h2 id="agences-list-title">Liste des agences</h2>
                                <p>{{ $agences->count() }} agence{{ $agences->count() === 1 ? '' : 's' }}</p>
                            </div>
                        </div>

                        <div class="voyages-table-wrap">
                            <table class="voyages-table">
                                <caption class="sr-only">Agences enregistrées</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Agence</th>
                                        <th scope="col">Responsable</th>
                                        <th scope="col">E-mail</th>
                                        <th scope="col">Téléphone</th>
                                        <th scope="col">Ville</th>
                                        <th scope="col">Pays</th>
                                        <th scope="col">Statut</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($agences as $agence)
                                        <tr>
                                            <td class="voyages-name">{{ $agence->nom }}</td>
                                            <td>{{ $agence->responsable ?: '—' }}</td>
                                            <td>{{ $agence->email ?: '—' }}</td>
                                            <td>{{ $agence->telephone ?: '—' }}</td>
                                            <td>{{ $agence->ville ?: '—' }}</td>
                                            <td>{{ $agence->pays ?: '—' }}</td>
                                            <td><span class="voyages-status" data-status="{{ $agence->statut }}">{{ $agence->statut }}</span></td>
                                            <td>
                                                <div class="voyages-row-actions">
                                                    <a href="{{ route('agences.edit', $agence) }}" class="voyage-action voyage-action-edit" aria-label="Modifier {{ $agence->nom }}" title="Modifier">
                                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                                    </a>
                                                    <form method="POST" action="{{ route('agences.destroy', $agence) }}" onsubmit="return confirm('Confirmer la suppression de cette agence ?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="voyage-action voyage-action-delete" aria-label="Supprimer {{ $agence->nom }}" title="Supprimer">
                                                            <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8">
                                                <div class="voyages-empty-state">
                                                    <strong>Aucune agence enregistrée</strong>
                                                    <span>Les agences ajoutées apparaîtront ici.</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
@endsection

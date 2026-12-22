@extends('layouts.index')
@section('content')
                    <section class="voyages-page-heading" aria-labelledby="groupes-title">
                        <div>
                            <p class="eyebrow">ORGANISATION</p>
                            <h1 id="groupes-title">Groupes</h1>
                            <p class="page-subtitle">Consultez les groupes enregistrés et leurs voyages.</p>
                        </div>
                        @if (! auth()->user()?->isDestinationManager())
                            <a href="{{ route('groupes.create') }}" class="button button-primary voyages-add-button">
                                <span class="material-symbols-rounded" aria-hidden="true">add</span>
                                <span>Ajouter un groupe</span>
                            </a>
                        @endif
                    </section>

                    @if (session('success'))
                        <p class="voyages-flash" role="status">{{ session('success') }}</p>
                    @endif

                    <section class="voyages-list-panel" aria-labelledby="groupes-list-title">
                        <div class="voyages-list-heading">
                            <div>
                                <h2 id="groupes-list-title">Liste des groupes</h2>
                                <p>{{ $groupes->count() }} groupe{{ $groupes->count() === 1 ? '' : 's' }}</p>
                            </div>
                        </div>

                        @if (! auth()->user()?->isDestinationManager())
                            <form method="GET" action="{{ route('groupes.index') }}" class="voyages-form">
                                <div class="voyages-form-grid">
                                    <div class="field">
                                        <label for="agence_id">Filtrer par agence</label>
                                        <select id="agence_id" name="agence_id" onchange="this.form.submit()">
                                            <option value="">Toutes les agences</option>
                                            @foreach ($agences as $agence)
                                                <option value="{{ $agence->id }}" @selected($agenceId === $agence->id)>
                                                    {{ $agence->nom }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="voyages-form-actions">
                                    <button type="submit" class="button button-primary">Filtrer</button>
                                    @if ($agenceId)
                                        <a href="{{ route('groupes.index') }}" class="button button-secondary">Effacer le filtre</a>
                                    @endif
                                </div>
                            </form>
                        @endif

                        <div class="voyages-table-wrap">
                            <table class="voyages-table">
                                <caption class="sr-only">Groupes enregistrés</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Groupe</th>
                                        <th scope="col">Référence</th>
                                        <th scope="col">Voyage</th>
                                        @if (! auth()->user()?->isDestinationManager())
                                            <th scope="col">Agence</th>
                                        @endif
                                        <th scope="col">Date de départ</th>
                                        <th scope="col">Date de retour</th>
                                        <th scope="col">Capacité</th>
                                        <th scope="col">Statut</th>
                                        @if (! auth()->user()?->isDestinationManager())
                                            <th scope="col">Actions</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($groupes as $groupe)
                                        <tr>
                                            <td class="voyages-name">{{ $groupe->nom }}</td>
                                            <td>{{ $groupe->reference }}</td>
                                            <td>{{ $groupe->voyage?->nom ?? '—' }}</td>
                                            @if (! auth()->user()?->isDestinationManager())
                                                <td>{{ $groupe->groupeAgences->map(fn ($groupeAgence) => $groupeAgence->voyageAgence?->agence?->nom)->filter()->join(', ') ?: '—' }}</td>
                                            @endif
                                            <td>{{ $groupe->date_depart->format('d/m/Y') }}</td>
                                            <td>{{ $groupe->date_retour->format('d/m/Y') }}</td>
                                            <td>{{ $groupe->capacite ?? '—' }}</td>
                                            <td><span class="voyages-status" data-status="{{ $groupe->statut }}">{{ $statuts[$groupe->statut] ?? $groupe->statut }}</span></td>
                                            @if (! auth()->user()?->isDestinationManager())
                                            <td>
                                                <div class="voyages-row-actions">
                                                    <a href="{{ route('groupes.edit', $groupe) }}" class="voyage-action voyage-action-edit" aria-label="Modifier {{ $groupe->nom }}" title="Modifier">
                                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                                    </a>
                                                    <form method="POST" action="{{ route('groupes.destroy', $groupe) }}" onsubmit="return confirm('Confirmer la suppression de ce groupe ?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="voyage-action voyage-action-delete" aria-label="Supprimer {{ $groupe->nom }}" title="Supprimer">
                                                            <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ auth()->user()?->isDestinationManager() ? 7 : 9 }}">
                                                <div class="voyages-empty-state">
                                                    <span class="voyages-empty-icon" aria-hidden="true">
                                                        <span class="material-symbols-rounded">groups</span>
                                                    </span>
                                                    <strong>{{ $agenceId ? 'Aucun groupe pour cette agence' : 'Aucun groupe enregistré' }}</strong>
                                                    <span>{{ $agenceId ? 'Aucun groupe n’est associé à l’agence sélectionnée.' : 'Les groupes créés apparaîtront ici.' }}</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
@endsection

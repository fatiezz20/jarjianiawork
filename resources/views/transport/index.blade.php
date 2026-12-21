@extends('layouts.index')

@section('content')
    <section class="dossiers-overview transport-preview" aria-labelledby="transport-title">
        <header class="dossiers-heading">
            <div>
                <h1 id="transport-title">Gestion des transports</h1>
                <p>Vue générale par voyage et groupe</p>
            </div>
            <a class="button transport-add" href="{{ route('transport.create', ['voyage_id' => $voyage?->id, 'groupe_id' => $groupe?->id]) }}">
                <span class="material-symbols-rounded" aria-hidden="true">add</span>
                Ajouter Transport
            </a>
        </header>

        @include('transport.alerts')

        <form class="transport-selects" method="GET" action="{{ route('transport.index') }}">
            <div class="dossiers-filter">
                <label for="transport-voyage">Voyage</label>
                <select id="transport-voyage" name="voyage_id" onchange="this.form.elements.groupe_id.disabled = true; this.form.requestSubmit()" @disabled($voyages->isEmpty())>
                    @forelse ($voyages as $option)
                        <option value="{{ $option->id }}" @selected($option->id === $voyage?->id)>{{ $option->nom }}</option>
                    @empty
                        <option>Aucun voyage</option>
                    @endforelse
                </select>
            </div>
            <div class="dossiers-filter">
                <label for="transport-groupe">Groupe</label>
                <select id="transport-groupe" name="groupe_id" onchange="this.form.requestSubmit()" @disabled(! $groupe)>
                    @forelse ($voyage?->groupes ?? [] as $option)
                        <option value="{{ $option->id }}" @selected($option->id === $groupe?->id)>{{ $option->nom }} · {{ $option->date_depart->format('d/m/Y') }}</option>
                    @empty
                        <option>Aucun groupe pour ce voyage</option>
                    @endforelse
                </select>
            </div>
            <noscript><button type="submit" class="button button-secondary">Filtrer</button></noscript>
        </form>

        <div class="voyages-table-wrap" tabindex="0" role="region" aria-label="Tableau des transports">
            <table class="voyages-table transport-table">
                <thead>
                    <tr>
                        <th scope="col">Pays</th>
                        <th scope="col" class="transport-price">Prix total Transport</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lignes as $cle => $ligne)
                        <tr>
                            <th scope="row">
                                <span class="inline-flex items-center gap-2">
                                    <span class="material-symbols-rounded" aria-hidden="true">location_on</span>
                                    {{ $ligne['pays'] }}
                                </span>
                            </th>
                            <td class="transport-price">
                                @forelse ($ligne['total'] as $devise => $total)
                                    <span class="block">{{ \App\Services\TransportCouts::formater($total) }} {{ $devise }}</span>
                                @empty
                                    <span class="transport-cost-note">{{ $ligne['non_ventile'] ? 'Montant non ventilé' : 'En attente de devis' }}</span>
                                @endforelse
                                @if ($ligne['provisoire'] && $ligne['total'] !== [])
                                    <small class="transport-cost-note">Total provisoire</small>
                                @endif
                                @if ($ligne['non_ventile'] && $ligne['total'] !== [])
                                    <small class="transport-cost-note">+ transport multination</small>
                                @endif
                            </td>
                            <td>
                                <div class="voyages-row-actions">
                                    <a class="button transport-show" href="{{ route('transport.pays.show', [$groupe, $cle]) }}" aria-label="Voir les transports · {{ $ligne['pays'] }}">
                                        <span class="material-symbols-rounded" aria-hidden="true">visibility</span> Show
                                    </a>
                                    <a class="icon-button" href="{{ route('transport.pays.edit', [$groupe, $cle]) }}" aria-label="Modifier les transports · {{ $ligne['pays'] }}" title="Modifier">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                    </a>
                                    <a class="icon-button" href="{{ route('transport.pays.lien', [$groupe, $cle]) }}" aria-label="Lien · {{ $ligne['pays'] }}" title="Lien">
                                        <span class="material-symbols-rounded" aria-hidden="true">link</span>
                                    </a>
                                    <form method="POST" action="{{ route('transport.pays.destroy', [$groupe, $cle]) }}" onsubmit="return confirm('Supprimer les prestations de cette ligne ?')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="confirmer" value="1">
                                        <button type="submit" class="icon-button transport-delete" aria-label="Supprimer les transports · {{ $ligne['pays'] }}" title="Supprimer">
                                            <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3">{{ $groupe ? 'Aucun transport pour ce groupe.' : 'Sélectionnez un voyage avec un groupe pour gérer ses transports.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </section>
@endsection

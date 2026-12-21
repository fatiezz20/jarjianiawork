@extends('layouts.index')

@section('content')
    <section class="dossiers-overview transport-preview" aria-labelledby="transport-devis-title">
        <header class="dossiers-heading">
            <div>
                <h1 id="transport-devis-title">Devis · {{ $transport->transporteur?->nom ?? 'Transporteur à renseigner' }}</h1>
                <p>{{ $transport->groupe->voyage->nom }} · {{ $transport->groupe->nom }}</p>
            </div>
            <div class="transport-inline">
                <a class="button button-secondary" href="{{ route('transport.show', $transport) }}">Retour à la prestation</a>
                <a class="button button-secondary" href="{{ route('transport.circuit.pdf', $transport) }}">PDF sans prix</a>
                <a class="button button-secondary" href="{{ route('transport.show', $transport) }}#prestation-liens">Partager le programme</a>
            </div>
        </header>
        @include('transport.alerts')

        <section class="transport-block" aria-labelledby="liste-devis-transport">
            <h2 id="liste-devis-transport">Liste des devis</h2>
            @if ($transport->devis->isEmpty())
                <p>Aucun devis enregistré.</p>
            @else
                <div class="voyages-table-wrap" tabindex="0" role="region" aria-label="Versions des devis">
                    <table class="voyages-table transport-devis-table">
                        <thead>
                            <tr>
                                <th scope="col">Version</th>
                                <th scope="col">Type de devis</th>
                                <th scope="col">Montant</th>
                                <th scope="col">Statut</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transport->devis as $version)
                                @php
                                    $notesJours = $version->jours->pluck('notes')->filter(fn ($note) => filled($note));
                                    $info = $version->infos_prestataire ?? [];
                                    $vehicule = array_filter([
                                        \App\Models\Transport::VEHICULES[$info['type_vehicule'] ?? ''] ?? null,
                                        $info['modele_vehicule'] ?? null,
                                        $info['annee_vehicule'] ?? null,
                                        isset($info['capacite']) ? $info['capacite'].' places' : null,
                                    ]);
                                @endphp
                                <tr>
                                    <th scope="row">
                                        Version {{ $version->version }}
                                        <small class="transport-cost-note">{{ $version->transport_lien_partage_id ? 'Lien prestataire' : 'Saisie interne' }}</small>
                                        @if ($version->soumis_le)
                                            <small class="transport-cost-note">{{ $version->soumis_le->format('d/m/Y H:i') }}</small>
                                        @endif
                                    </th>
                                    <td>
                                        {{ \App\Models\TransportDevis::TYPES[$version->type_devis] }}
                                        @if ($version->type_devis === 'initial')
                                            <small class="transport-cost-note">{{ \App\Models\Transport::MODES[$version->mode_tarification] }}</small>
                                            @if (isset($info['nom_societe']))<span class="block">{{ $info['nom_societe'] }}</span>@endif
                                            @if ($vehicule !== [])<small class="transport-cost-note">{{ implode(' · ', $vehicule) }}</small>@endif
                                        @endif
                                    </td>
                                    <td class="transport-devis-montant">
                                        @forelse ($montants[$version->id] as $devise => $montant)
                                            <span class="block">{{ \App\Services\TransportCouts::formater($montant) }} {{ $devise }}</span>
                                        @empty
                                            <span class="transport-cost-note">En attente de devis</span>
                                        @endforelse
                                    </td>
                                    <td>{{ \App\Models\TransportDevis::STATUTS[$version->statut] }}</td>
                                    <td>
                                        <div class="transport-inline">
                                            <a class="button button-secondary" href="{{ route('transport.circuit.devis-pdf', [$transport, 'version' => $version->id]) }}">PDF devis</a>
                                            @if ($version->type_devis === 'initial' && $version->statut === 'soumis')
                                                <form method="POST" action="{{ route('transport.devis.accepter', [$transport, $version]) }}" onsubmit="return confirm('Accepter ce devis et appliquer les informations renseignées à la prestation ?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="button button-primary" type="submit">Accepter</button>
                                                </form>
                                            @endif
                                        </div>
                                        @if (filled($version->notes_generales) || $notesJours->isNotEmpty())
                                            <details class="transport-devis-notes">
                                                <summary>Notes</summary>
                                                @if (filled($version->notes_generales))<p>{{ $version->notes_generales }}</p>@endif
                                                @if ($notesJours->isNotEmpty())
                                                    <ul>
                                                        @foreach ($notesJours as $note)
                                                            <li>{{ $note }}</li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </details>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="transport-block" aria-labelledby="transport-devis-saisie">
            <div class="dossiers-heading">
                <h2 id="transport-devis-saisie">{{ \App\Models\TransportDevis::TYPES[$etat['type']] }}</h2>
                @if ($etat['initialAccepte'])
                    <a class="button button-secondary" href="{{ route('transport.devis.edit', [$transport, 'type' => $etat['type'] === 'initial' ? 'complementaire' : 'initial']) }}">
                        {{ $etat['type'] === 'initial' ? 'Devis complémentaire (EXTRAS)' : 'Réviser le devis initial' }}
                    </a>
                @endif
            </div>
            @include('transport.devis-form', ['action' => route('transport.devis.update', $transport)])
        </section>
    </section>
@endsection

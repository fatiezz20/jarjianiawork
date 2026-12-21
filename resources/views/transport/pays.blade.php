@extends('layouts.index')

@section('content')
    <section class="dossiers-overview transport-preview transport-detail" aria-labelledby="transport-country-title">
        <header class="transport-detail-header">
            <div class="transport-detail-heading">
                <span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">public</span>
                <div>
                    <h1 id="transport-country-title">{{ $modifier ? 'Modifier les transports' : 'Transports' }} · {{ $ligne['pays'] }}</h1>
                    <p>{{ $groupe->voyage->nom }} · {{ $groupe->reference }} · Départ le {{ $groupe->date_depart->format('d/m/Y') }}</p>
                </div>
            </div>
            <div class="transport-inline">
                <a class="button button-secondary" href="{{ route('transport.index', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]) }}">
                    <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span> Retour au tableau
                </a>
                @if ($modifier)
                    <a class="button button-primary" href="{{ route('transport.create', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id, 'pays' => $cle !== \App\Services\TransportCouts::NON_VENTILE ? $ligne['pays'] : null]) }}">
                        <span class="material-symbols-rounded" aria-hidden="true">add</span> Ajouter une prestation
                    </a>
                @else
                    <a class="button button-primary" href="{{ route('transport.pays.edit', [$groupe, $cle]) }}">
                        <span class="material-symbols-rounded" aria-hidden="true">edit</span> Modifier
                    </a>
                @endif
            </div>
        </header>

        @include('transport.alerts')

        <section class="transport-block transport-detail-card" aria-labelledby="transport-country-cost">
            <div class="transport-detail-bar">
                <div class="transport-detail-section-title">
                    <span class="material-symbols-rounded icon-accent-blue" aria-hidden="true">payments</span>
                    <h2 id="transport-country-cost">Coût total</h2>
                </div>
                @if ($ligne['provisoire'] && $ligne['total'] !== [])
                    <span class="transport-detail-tag">Total provisoire</span>
                @endif
            </div>
            <ul class="transport-country-totals">
                @forelse ($ligne['total'] as $devise => $montant)
                    <li><strong>{{ \App\Services\TransportCouts::formater($montant) }}</strong> {{ $devise }}</li>
                @empty
                    <li>{{ $ligne['non_ventile'] ? 'Montant non ventilé' : 'En attente de devis' }}</li>
                @endforelse
            </ul>
            @if ($ligne['non_ventile'])
                <div><a class="button button-secondary" href="{{ route('transport.pays.show', [$groupe, \App\Services\TransportCouts::NON_VENTILE]) }}">Voir les prestations couvrant plusieurs pays</a></div>
            @endif
        </section>

        <section class="transport-block-body" aria-labelledby="transport-country-services">
            <div class="transport-detail-bar">
                <h2 id="transport-country-services">Prestations</h2>
                <span class="transport-detail-tag">{{ count($ligne['transports']) }} {{ count($ligne['transports']) === 1 ? 'prestation' : 'prestations' }}</span>
            </div>
            <div class="transport-detail-grid">
                @foreach ($ligne['transports'] as $prestation)
                    <article class="transport-block transport-detail-card">
                        <div class="transport-detail-section-title">
                            <span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">directions_bus</span>
                            <h3>{{ $prestation->transporteur?->nom ?? 'Transporteur à renseigner' }}</h3>
                        </div>
                        @php($zones = $prestation->zones->map(fn ($zone) => $zone->ville ? $zone->ville.' ('.$zone->pays.')' : $zone->pays))
                        <dl class="transport-info-grid">
                            <div><dt>Départ</dt><dd>{{ $zones->first() ?? 'Non renseigné' }}</dd></div>
                            @if ($zones->count() > 1)
                                <div><dt>Autres villes et zones couvertes</dt><dd>{{ $zones->skip(1)->join(', ') }}</dd></div>
                            @endif
                            <div><dt>Dates</dt><dd>{{ $prestation->date_debut->format('d/m/Y') }} au {{ $prestation->date_fin->format('d/m/Y') }}</dd></div>
                            <div><dt>Tarification prévue</dt><dd>{{ \App\Models\Transport::MODES[$prestation->mode_tarification_prevu] }} · {{ $prestation->devise }}</dd></div>
                        </dl>
                        <div class="transport-inline transport-card-actions">
                            <a class="button button-secondary" href="{{ route('transport.show', $prestation) }}">
                                <span class="material-symbols-rounded" aria-hidden="true">visibility</span> Voir la prestation
                            </a>
                            <a class="button {{ $modifier ? 'button-primary' : 'button-secondary' }}" href="{{ route('transport.edit', $prestation) }}">
                                <span class="material-symbols-rounded" aria-hidden="true">edit</span> Modifier
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </section>
@endsection

@extends('layouts.index')

@section('content')
    @php
        $montant = fn (?string $prix): string => $prix === null ? '—' : str_replace('.', ',', $prix).' '.$tarif->devise;
    @endphp

    <section class="dossiers-dashboard" aria-labelledby="tarif-detail-title">
        <header class="dossiers-hero">
            <div>
                <h1 id="tarif-detail-title">Détail du tarif</h1>
                <p>{{ $hotel->nom }} · {{ $sejour->voyage->nom }}</p>
            </div>
            <div class="hotels-actions">
                <a class="button button-secondary" href="{{ $retour }}">Retour au tableau</a>
                <a class="button button-primary" href="{{ route('hotels.tarifs.edit', $tarif) }}">
                    <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                    Modifier le tarif
                </a>
            </div>
        </header>

        <div class="grid gap-4 xl:grid-cols-2">
            <section class="voyages-list-panel" aria-labelledby="tarif-hotel-title">
                <header class="voyages-list-heading">
                    <h2 id="tarif-hotel-title">Hôtel</h2>
                    <a class="voyage-program-link" href="{{ route('hotels.show', $hotel) }}">Fiche de l’hôtel</a>
                </header>
                <dl class="hotel-detail-grid">
                    <div>
                        <dt>Ville et pays</dt>
                        <dd>{{ $hotel->ville }}{{ $hotel->pays ? ' · '.$hotel->pays : '' }}</dd>
                    </div>
                    <div>
                        <dt>Étoiles</dt>
                        <dd>{{ $hotel->etoiles ? $hotel->etoiles.' ★' : '—' }}</dd>
                    </div>
                    <div>
                        <dt>Localisation</dt>
                        <dd>
                            @if ($hotel->google_maps_url)
                                <a class="voyage-program-link" href="{{ $hotel->google_maps_url }}" target="_blank" rel="noopener noreferrer">Ouvrir Google Maps</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="voyages-list-panel" aria-labelledby="tarif-complements-title">
                <header class="voyages-list-heading">
                    <h2 id="tarif-complements-title">Tarifs enfants et taxe</h2>
                </header>
                <dl class="hotel-detail-grid">
                    @foreach (\App\Models\TarifHotel::TARIFS_ENFANTS as $champ => $label)
                        <div>
                            <dt>Enfant {{ $label }}</dt>
                            <dd>{{ $montant($tarif->$champ) }}</dd>
                        </div>
                    @endforeach
                    <div>
                        <dt>Taxe</dt>
                        <dd>{{ $montant($tarif->taxe) }}{{ $tarif->taxe !== null && $tarif->unite_taxe ? ' · '.$tarif->unite_taxe : '' }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        <section class="voyages-list-panel" aria-labelledby="tarif-notes-title">
            <header class="voyages-list-heading">
                <h2 id="tarif-notes-title">Notes et conditions</h2>
            </header>
            <p class="hotel-tarif-note">{{ filled($tarif->notes) ? $tarif->notes : 'Aucune note renseignée.' }}</p>
        </section>

        <section class="voyages-list-panel" aria-labelledby="tarif-sejour-title">
            <header class="voyages-list-heading">
                <h2 id="tarif-sejour-title">Séjour et période</h2>
            </header>
            <dl class="hotel-detail-grid">
                <div>
                    <dt>Nombre de nuits</dt>
                    <dd>{{ $sejour->nombre_nuits }}</dd>
                </div>
                <div>
                    <dt>Saison</dt>
                    <dd>{{ \App\Models\TarifHotel::SAISONS[$tarif->saison] }}</dd>
                </div>
                <div>
                    <dt>Dates de validité</dt>
                    <dd>{{ $tarif->date_debut->format('d/m/Y') }} – {{ $tarif->date_fin->format('d/m/Y') }}</dd>
                </div>
            </dl>
        </section>

        <section class="voyages-list-panel" aria-labelledby="tarif-chambres-title">
            <header class="voyages-list-heading">
                <h2 id="tarif-chambres-title">Tarifs des chambres</h2>
                <span class="dossiers-passenger-count">{{ $tarif->devise }}</span>
            </header>
            <div class="voyages-table-wrap">
                <table class="voyages-table hotel-detail-table">
                    <thead>
                        <tr>
                            <th scope="col">Type de chambre</th>
                            <th scope="col">Par chambre et par nuit</th>
                            <th scope="col">Par personne pour le séjour</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (\App\Models\TarifHotel::CHAMBRES as $champ => $chambre)
                            <tr>
                                <th scope="row">{{ $chambre['label'] }}</th>
                                <td>{{ $montant($tarif->$champ) }}</td>
                                <td>{{ $montant($prixSejour[$champ]) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection

@extends('layouts.index')

@section('content')
    @php
        $zones = $transport->zones->map(fn ($zone) => $zone->ville ? $zone->ville.' ('.$zone->pays.')' : $zone->pays);
        $joursTransport = array_filter($circuit, fn (array $jour): bool => ! $jour['extra_seulement']);
        $saisiePrixParJour = $modeTarification === 'journalier' && $joursTransport !== [];
        $trajetsExtraParDate = array_column($etatTarifs['programme'] ?? [], 'trajets_extra', 'date');
        $saisiePrixTrajetsExtra = array_filter($trajetsExtraParDate) !== [];
    @endphp
    <section class="dossiers-overview transport-preview transport-detail" aria-labelledby="transport-prestation-title">
        <header class="transport-detail-header">
            <div class="transport-detail-heading">
                <span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">directions_bus</span>
                <div>
                    <h1 id="transport-prestation-title">{{ $transport->transporteur?->nom ?? 'Transporteur à renseigner' }}</h1>
                    <p>{{ $transport->groupe->voyage->nom }} · {{ $transport->groupe->reference }}</p>
                </div>
            </div>
            <div class="transport-inline">
                <a class="button button-secondary" href="{{ route('transport.index', ['voyage_id' => $transport->groupe->voyage_id, 'groupe_id' => $transport->groupe_id]) }}">
                    <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span> Retour au tableau
                </a>
                <a class="button button-secondary" href="#prestation-liens">
                    <span class="material-symbols-rounded" aria-hidden="true">link</span> Partager le programme
                </a>
                <a class="button button-primary" href="{{ route('transport.edit', $transport) }}">
                    <span class="material-symbols-rounded" aria-hidden="true">edit</span> Modifier
                </a>
            </div>
        </header>

        @include('transport.alerts')

        <div class="transport-detail-grid">
            <section class="transport-block transport-detail-card" aria-labelledby="prestation-infos">
                <div class="transport-detail-section-title">
                    <span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">route</span>
                    <h2 id="prestation-infos">Prestation et véhicule</h2>
                </div>
                <dl class="transport-info-grid">
                    <div><dt>Départ</dt><dd>{{ $zones->first() ?? 'Non renseigné' }}</dd></div>
                    @if ($zones->count() > 1)
                        <div><dt>Autres villes et zones couvertes</dt><dd>{{ $zones->skip(1)->join(', ') }}</dd></div>
                    @endif
                    <div><dt>Dates</dt><dd>{{ $transport->date_debut->format('d/m/Y') }} au {{ $transport->date_fin->format('d/m/Y') }}</dd></div>
                    <div><dt>Véhicule</dt><dd>{{ \App\Models\Transport::VEHICULES[$transport->type_vehicule] ?? 'Non renseigné' }}{{ $transport->modele_vehicule ? ' · '.$transport->modele_vehicule : '' }}{{ $transport->annee_vehicule ? ' · '.$transport->annee_vehicule : '' }}</dd></div>
                    @if ($transport->capacite)
                        <div><dt>Capacité</dt><dd>{{ $transport->capacite }} places</dd></div>
                    @endif
                    <div><dt>Tarification</dt><dd>{{ \App\Models\Transport::MODES[$modeTarification] }} · {{ $transport->devise }}</dd></div>
                    @if ($transport->transporteur?->whatsapp)
                        <div><dt>WhatsApp</dt><dd>{{ $transport->transporteur->whatsapp }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="transport-block transport-detail-card" aria-labelledby="prestation-couts">
                <div class="transport-detail-bar">
                    <div class="transport-detail-section-title">
                        <span class="material-symbols-rounded icon-accent-blue" aria-hidden="true">payments</span>
                        <h2 id="prestation-couts">Coûts et devis</h2>
                    </div>
                    @if ($cout['provisoire'])
                        <span class="transport-detail-tag">Total provisoire</span>
                    @endif
                </div>
                <dl class="transport-cost-breakdown">
                    @foreach (['initial' => 'Devis initial', 'extras' => 'Extras acceptés', 'tips' => 'Driver Tips', 'total' => 'Coût opérationnel'] as $cle => $libelle)
                        <div @class(['transport-cost-line', 'transport-cost-total' => $cle === 'total'])>
                            <dt>{{ $libelle }}</dt>
                            <dd>
                                @forelse ($cout[$cle] as $devise => $montant)
                                    <span>{{ \App\Services\TransportCouts::formater($montant) }} {{ $devise }}</span>
                                @empty
                                    <small>{{ in_array($cle, ['initial', 'total'], true) ? 'En attente de devis' : 'Aucun' }}</small>
                                @endforelse
                            </dd>
                        </div>
                    @endforeach
                </dl>
                <div>
                    <a class="button button-secondary" href="{{ route('transport.devis.edit', $transport) }}">
                        <span class="material-symbols-rounded" aria-hidden="true">receipt_long</span> Saisir ou consulter un devis
                    </a>
                </div>
            </section>
        </div>

        <section class="transport-block transport-detail-card" aria-labelledby="prestation-programme">
            <div class="transport-detail-bar">
                <div class="transport-detail-section-title">
                    <span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">calendar_month</span>
                    <h2 id="prestation-programme">Programme et tarifs</h2>
                </div>
                @if ($joursTransport !== [])
                    <a class="button button-secondary" href="{{ route('transport.circuit.pdf', $transport) }}">
                        <span class="material-symbols-rounded" aria-hidden="true">download</span> PDF sans prix
                    </a>
                @endif
            </div>

            @if ($joursTransport === [])
                <p>{{ $programmeAutomatique ? 'Aucune journée du programme dans la période de la prestation.' : 'Aucune journée programmée pour cette prestation.' }}</p>
            @else
                <ol class="transport-itinerary">
                    @foreach ($joursTransport as $jour)
                        @php($depuisProgramme = $jour['source_programme'] ?? false)
                        <li @class([
                            'transport-itinerary-day' => ! $depuisProgramme,
                            'grid items-center gap-x-4 gap-y-3 border-t border-[var(--border)] py-4' => $depuisProgramme,
                            'sm:grid-cols-[minmax(0,1fr)_minmax(7rem,10rem)]' => $depuisProgramme && $saisiePrixParJour,
                        ])>
                            <div @class(['transport-itinerary-date', 'min-w-0 flex-wrap' => $depuisProgramme]) id="prestation-jour-{{ $jour['id'] }}">
                                <strong @class(['min-w-0 break-words' => $depuisProgramme])>Jour {{ $jour['numero'] }}@if ($depuisProgramme && filled($jour['titre'])) — {{ $jour['titre'] }}@endif</strong>
                                @if ($depuisProgramme)
                                    <time datetime="{{ $jour['id'] }}">{{ $jour['date'] }}</time>
                                @else
                                    <small>{{ $jour['date'] }}</small>
                                @endif
                            </div>
                            <div @class([
                                'grid min-w-0 items-start gap-3',
                                'sm:grid-cols-[minmax(0,1fr)_minmax(7rem,10rem)]' => ! $depuisProgramme && $saisiePrixParJour,
                            ])>
                                @unless ($depuisProgramme)
                                    <div class="transport-itinerary-content">
                                        <h3>{{ filled($jour['titre']) ? $jour['titre'] : 'Programme du jour' }}</h3>
                                        @if ($jour['etapes'] !== [])
                                            <ol class="transport-etapes">
                                                @foreach ($jour['etapes'] as $etape)
                                                    <li>
                                                        @if ($etape['horaire'])
                                                            <time datetime="{{ $etape['horaire'] }}">{{ $etape['horaire'] }}</time> ·
                                                        @endif
                                                        {{ $etape['nom'] }}
                                                        @if ($etape['description'])<p class="transport-detail-note">{{ $etape['description'] }}</p>@endif
                                                    </li>
                                                @endforeach
                                            </ol>
                                        @endif
                                        @if (filled($jour['notes']))<p class="transport-detail-note">{{ $jour['notes'] }}</p>@endif
                                    </div>
                                @endunless
                                @if ($saisiePrixParJour)
                                    @php($prix = old('jours.'.$jour['id'].'.prix', $prixParJour->get($jour['id']) ?? $prixParJour->get($jour['prix_id'] ?? '')))
                                    <label @class(['field', 'w-full max-w-40 sm:justify-self-end' => $depuisProgramme])>Prix du jour ({{ $transport->devise }})
                                        <input form="prestation-tarifs" name="jours[{{ $jour['id'] }}][prix]"
                                            type="number" min="0" max="9999999999.9999" step="0.0001" inputmode="decimal"
                                            aria-describedby="prestation-jour-{{ $jour['id'] }}" value="{{ is_scalar($prix) ? $prix : '' }}">
                                    </label>
                                @endif
                            </div>
                            @if ($depuisProgramme && filled($jour['notes']))
                                <details class="col-span-full" data-transport-description>
                                    <summary class="text-sm">Description</summary>
                                    <p class="transport-detail-note">{{ $jour['notes'] }}</p>
                                </details>
                            @endif
                            @if ($depuisProgramme && ! empty($trajetsExtraParDate[$jour['id']]))
                                <details class="col-span-full" data-transport-trajets-extra>
                                    <summary class="w-fit text-sm" aria-label="Trajets extra du jour {{ $jour['numero'] }}">Trajets extra</summary>
                                    <ul class="m-0 grid list-none gap-3 p-0 text-sm">
                                        @foreach ($trajetsExtraParDate[$jour['id']] as $cle => $trajetExtra)
                                            @php($prixExtra = old('prix_trajets_extra.'.$cle, $transport->prix_trajets_extra[$cle] ?? ''))
                                            <li class="grid items-center gap-x-4 gap-y-2 sm:grid-cols-[minmax(0,1fr)_minmax(7rem,10rem)]">
                                                <span id="trajet-extra-{{ $cle }}" class="transport-detail-note min-w-0 break-words">{{ $trajetExtra }}</span>
                                                <label class="field w-full max-w-40">Prix ({{ $transport->devise }})
                                                    <input form="prestation-tarifs" name="prix_trajets_extra[{{ $cle }}]"
                                                        type="number" min="0" max="9999999999.9999" step="0.0001" inputmode="decimal"
                                                        aria-describedby="trajet-extra-{{ $cle }}" value="{{ is_scalar($prixExtra) ? $prixExtra : '' }}">
                                                </label>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
            @if ($saisiePrixParJour || $saisiePrixTrajetsExtra)
                <form id="prestation-tarifs" class="transport-inline" method="POST" action="{{ route('transport.prix.update', $transport) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="brouillon_id" value="{{ $etatTarifs['brouillon']?->id }}">
                    <input type="hidden" name="revision" value="{{ $etatTarifs['brouillon']?->revision ?? 0 }}">
                    <button type="submit" class="button button-primary">
                        <span class="material-symbols-rounded" aria-hidden="true">save</span> Enregistrer les prix
                    </button>
                </form>
            @endif
        </section>

        @if ($extrasParId->isNotEmpty())
            <section class="transport-block transport-detail-card" aria-labelledby="prestation-extras">
                <h2 id="prestation-extras">Trajets supplémentaires</h2>
                @foreach ($extrasParId as $extra)
                    @php($propositions = $extra->propositions)
                    <div class="transport-extra" id="extra-{{ $extra->id }}">
                        <div class="transport-detail-bar">
                            <strong>EXTRA · {{ $extra->description }}</strong>
                            <span class="transport-detail-tag">
                                {{ $extra->statut === 'en_attente' && $propositions->contains('statut', 'brouillon') ? 'Prix en brouillon' : \App\Models\TransportExtra::STATUTS[$extra->statut] }}
                            </span>
                        </div>
                        <time datetime="{{ $extra->date->toDateString() }}">{{ $extra->date->format('d/m/Y') }}</time>
                        @if ($extra->itineraire)<p class="transport-detail-note">{{ $extra->itineraire }}</p>@endif
                        @if ($extra->notes)<p class="transport-detail-note">{{ $extra->notes }}</p>@endif
                        @foreach ($propositions as $proposition)
                            <div class="transport-inline">
                                <span>{{ \App\Services\TransportCouts::formater(\App\Services\TransportCouts::unites($proposition->prix_propose)) }} {{ $proposition->devise }} · Version {{ $proposition->devis->version }} · {{ $proposition->statut === 'brouillon' ? 'Brouillon' : \App\Models\TransportExtra::STATUTS[$proposition->statut] }}</span>
                                @if ($proposition->statut === 'propose')
                                    <form class="transport-inline" method="POST" action="{{ route('transport.extras.decision', [$transport, $proposition]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="button button-primary" name="decision" value="accepter">Accepter</button>
                                        <button type="submit" class="button button-secondary" name="decision" value="refuser">Refuser</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </section>
        @endif

        <div class="transport-detail-grid">
            <section class="transport-block transport-detail-card" aria-labelledby="prestation-tips">
                <div class="transport-detail-section-title">
                    <span class="material-symbols-rounded icon-accent-blue" aria-hidden="true">wallet</span>
                    <h2 id="prestation-tips">Driver Tips</h2>
                </div>
                @forelse ($transport->tips as $tip)
                    <details class="transport-detail-disclosure">
                        <summary>{{ $tip->nom_chauffeur ?? 'Chauffeur' }} · {{ \App\Services\TransportCouts::formater(\App\Services\TransportCouts::unites($tip->montant)) }} {{ $tip->devise }}{{ $tip->date_versement ? ' · '.$tip->date_versement->format('d/m/Y') : '' }}</summary>
                        @include('transport.tip-fields', ['tip' => $tip])
                        <form method="POST" action="{{ route('transport.tips.destroy', [$transport, $tip]) }}" onsubmit="return confirm('Supprimer ce pourboire ?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="button button-secondary transport-delete">Supprimer le pourboire</button>
                        </form>
                    </details>
                @empty
                    <p>Aucun pourboire enregistré.</p>
                @endforelse
                <details>
                    <summary>Ajouter un pourboire</summary>
                    @include('transport.tip-fields', ['tip' => null])
                </details>
            </section>

            <section class="transport-block transport-detail-card" aria-labelledby="prestation-liens">
                <div class="transport-detail-section-title">
                    <span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">link</span>
                    <h2 id="prestation-liens">Liens de partage</h2>
                </div>
                <p>Le transporteur peut consulter le programme et envoyer son devis via le lien.</p>
                @if (blank(config('services.transport.portal_url')))
                    <p class="transport-cost-note">Configurez l’adresse publique du portail prestataire avant de générer un lien.</p>
                @endif
                @if ($urlPartage)
                    <label class="field">Copier le lien du transporteur
                        <input type="url" value="{{ $urlPartage }}" readonly onfocus="this.select()">
                    </label>
                @endif
                <form class="transport-inline transport-share-form" method="POST" action="{{ route('transport.liens.store', $transport) }}">
                    @csrf
                    <label class="field">Validité (jours) <input type="number" name="duree" value="14" min="1" max="90" required></label>
                    <button type="submit" class="button button-primary">Générer un lien</button>
                </form>
                @foreach ($transport->liens as $lien)
                    <div class="transport-detail-bar transport-detail-disclosure">
                        <div>
                            <span class="transport-detail-tag">{{ $lien->estActif() ? 'Actif' : ($lien->revoked_at ? 'Révoqué' : 'Expiré') }}</span>
                            <small>Validité jusqu’au {{ $lien->expires_at->format('d/m/Y H:i') }}</small>
                        </div>
                        @if ($lien->estActif())
                            <form method="POST" action="{{ route('transport.liens.destroy', [$transport, $lien]) }}" onsubmit="return confirm('Révoquer ce lien de partage ?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button button-secondary transport-delete">Révoquer</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </section>
        </div>
    </section>
@endsection

@extends('layouts.index')

@section('content')
    @php
        $tarifsProgramme = $intervenant->mode_tarification === 'journalier' ? $intervenant->tarifs_programme : null;
        $prixFormate = fn (mixed $prix): string => $prix === null ? 'En attente' : number_format((float) $prix, 2, ',', ' ').' '.$intervenant->devise;
    @endphp

    <section class="dossiers-overview activites-page" aria-labelledby="intervenant-nom">
        <header class="dossiers-heading activites-heading">
            <div class="flex items-center gap-3">
                <span class="material-symbols-rounded activites-heading-icon icon-accent-amber" aria-hidden="true">badge</span>
                <div>
                    <h1 id="intervenant-nom">{{ $intervenant->nom }}</h1>
                    <p>{{ \App\Models\Intervenant::TYPES[$intervenant->type] }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a class="button button-secondary" href="{{ route('intervenants.index', ['voyage_id' => $intervenant->groupe->voyage_id, 'groupe_id' => $intervenant->groupe_id]) }}">Retour au tableau</a>
                <a class="button activites-primary" href="{{ route('intervenants.edit', $intervenant) }}">
                    <span class="material-symbols-rounded" aria-hidden="true">edit</span> Modifier
                </a>
            </div>
        </header>

        @if (session('success'))
            <p class="voyages-flash" role="status">{{ session('success') }}</p>
        @endif

        <section class="activites-section" aria-labelledby="intervenant-informations">
            <h2 id="intervenant-informations">Informations de la mission</h2>
            <dl class="activites-summary">
                <div><dt>Voyage</dt><dd>{{ $intervenant->groupe->voyage->nom }}</dd></div>
                <div><dt>Groupe</dt><dd>{{ $intervenant->groupe->nom }}</dd></div>
                <div><dt>Lieu</dt><dd>{{ $intervenant->pays }}{{ $intervenant->ville ? ' · '.$intervenant->ville : '' }}</dd></div>
                <div><dt>Période</dt><dd>{{ $intervenant->date_debut->format('d/m/Y') }} – {{ $intervenant->date_fin->format('d/m/Y') }}</dd></div>
                @if ($intervenant->contact)
                    <div><dt>Téléphone / WhatsApp</dt><dd>{{ $intervenant->contact }}</dd></div>
                @endif
                @if ($intervenant->langue)
                    <div><dt>Langue</dt><dd>{{ $intervenant->langue }}</dd></div>
                @endif
                @if ($intervenant->origine)
                    <div><dt>Origine du guide</dt><dd>{{ \App\Models\Intervenant::ORIGINES[$intervenant->origine] }}</dd></div>
                @endif
                @if ($intervenant->origine === 'transport')
                    <div>
                        <dt>Transport associé</dt>
                        <dd>
                            @if ($intervenant->transport)
                                @php($zone = $intervenant->transport->zones->first())
                                <a class="voyage-program-link" href="{{ route('transport.show', $intervenant->transport) }}">
                                    {{ $intervenant->transport->transporteur?->nom ?? 'Voir la prestation' }}
                                    @if ($zone) · {{ $zone->ville ?: $zone->pays }}@endif
                                </a>
                            @else
                                Transport indisponible
                            @endif
                        </dd>
                    </div>
                @endif
            </dl>
        </section>

        <section class="activites-section" aria-labelledby="intervenant-cout">
            <h2 id="intervenant-cout">Coût de la mission</h2>
            <dl class="activites-summary">
                <div><dt>Tarification</dt><dd>{{ \App\Models\Intervenant::MODES[$intervenant->mode_tarification] }}</dd></div>
                @if ($intervenant->mode_tarification === 'journalier' && $tarifsProgramme === null)
                    <div><dt>Jours facturés</dt><dd>{{ $intervenant->nombre_jours }}</dd></div>
                    @if ($intervenant->prix !== null)
                        <div><dt>Prix par jour</dt><dd>{{ $prixFormate($intervenant->prix) }}</dd></div>
                    @endif
                @endif
                @if ($tarifsProgramme === null)
                    <div><dt>Coût total</dt><dd>{{ $intervenant->totalAffiche() }}</dd></div>
                @endif
            </dl>

            @if ($tarifsProgramme !== null)
                <section class="grid gap-3" aria-labelledby="intervenant-programme">
                    <h3 id="intervenant-programme" class="text-base font-semibold">Programme par jour</h3>

                    @forelse ($tarifsProgramme as $jour)
                        @php($description = filled($jour['description'] ?? null) ? $jour['description'] : ($jour['trajet'] ?? null))
                        <article class="transport-block transport-block-body">
                            <div class="flex flex-wrap items-start justify-between gap-x-5 gap-y-2">
                                <div class="min-w-0 flex-1 break-words">
                                    <h4 class="text-sm font-semibold">Jour {{ $jour['numero'] }}@if (filled($jour['titre'] ?? null)) — {{ $jour['titre'] }}@endif</h4>
                                    <time class="activites-muted text-sm" datetime="{{ $jour['date'] }}">{{ \Illuminate\Support\Carbon::parse($jour['date'])->format('d/m/Y') }}</time>
                                </div>
                                <dl class="m-0 grid shrink-0 gap-1">
                                    <dt class="activites-muted text-sm">Prix du jour</dt>
                                    <dd class="m-0 font-semibold tabular-nums">{{ $prixFormate($jour['prix'] ?? null) }}</dd>
                                </dl>
                            </div>

                            @if (filled($description))
                                <div class="grid gap-1">
                                    <h5 class="text-sm font-semibold">Description</h5>
                                    <p class="transport-detail-note m-0 break-words">{{ $description }}</p>
                                </div>
                            @endif

                            @if (filled($jour['trajet'] ?? null) && $jour['trajet'] !== $description)
                                <div class="grid gap-1">
                                    <h5 class="text-sm font-semibold">Trajet</h5>
                                    <p class="transport-detail-note m-0 break-words">{{ $jour['trajet'] }}</p>
                                </div>
                            @endif

                            @if (! empty($jour['trajets_extra']))
                                <div class="grid gap-2 border-t border-[var(--border)] pt-3">
                                    <h5 class="text-sm font-semibold">Visites extra</h5>
                                    <ul class="m-0 grid list-none gap-2 p-0">
                                        @foreach ($jour['trajets_extra'] as $extra)
                                            <li class="flex flex-wrap items-start justify-between gap-x-5 gap-y-1">
                                                <span class="transport-detail-note min-w-0 flex-1 break-words">{{ $extra['trajet'] }}</span>
                                                <strong class="shrink-0 text-sm tabular-nums">{{ $prixFormate($extra['prix'] ?? null) }}</strong>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </article>
                    @empty
                        <p class="activites-muted m-0">Aucune journée du programme ne correspond à la période de la mission.</p>
                    @endforelse
                </section>

                <div class="activites-total">
                    <span>Coût total</span>
                    <strong>{{ $intervenant->totalAffiche() }}</strong>
                </div>
            @endif
        </section>
    </section>
@endsection

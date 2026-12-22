@extends('layouts.index')

@section('content')
    @php
        $nombreJours = count($jours);
        $hotelsParId = $hotelsProgramme->keyBy('id');
        $titre = filled($groupe->programme_titre) ? $groupe->programme_titre : 'Programme de '.$voyage->nom;
    @endphp

    <section class="dossiers-overview activites-page" aria-labelledby="programme-titre">
        <header class="dossiers-heading activites-heading">
            <div class="flex items-center gap-3">
                <span class="material-symbols-rounded activites-heading-icon icon-accent-blue" aria-hidden="true">event_note</span>
                <div>
                    <h1 id="programme-titre">{{ $titre }}</h1>
                    <p>{{ $voyage->nom }} · {{ $groupe->nom }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a class="button button-secondary" href="{{ route('programmes.index') }}">Retour au tableau</a>
                @if (auth()->user()?->isAdmin() || auth()->user()?->isDestinationManager())
                    <a class="button activites-primary" href="{{ route('programmes.edit', ['voyage_id' => $voyage->id, 'groupe_id' => $groupe->id]) }}">
                        <span class="material-symbols-rounded" aria-hidden="true">edit</span> Modifier le programme
                    </a>
                @endif
            </div>
        </header>

        @if (session('success'))
            <p class="voyages-flash" role="status">{{ session('success') }}</p>
        @endif

        @if (! $dateDebutProgramme->isSameDay($groupe->date_depart) || ! $dateFinProgramme->isSameDay($groupe->date_retour))
            <dl class="activites-summary" aria-label="Dates du groupe">
                <div>
                    <dt>Date de départ du groupe</dt>
                    <dd><time datetime="{{ $groupe->date_depart->toDateString() }}">{{ $groupe->date_depart->format('d/m/Y') }}</time></dd>
                </div>
                <div>
                    <dt>Date de retour du groupe</dt>
                    <dd><time datetime="{{ $groupe->date_retour->toDateString() }}">{{ $groupe->date_retour->format('d/m/Y') }}</time></dd>
                </div>
                <div>
                    <dt>Durée du voyage</dt>
                    <dd>{{ $duree }} {{ $duree === 1 ? 'jour' : 'jours' }}</dd>
                </div>
            </dl>
        @endif

        <section class="activites-section" aria-labelledby="programme-jours-titre">
            <div class="activites-section-header">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="programme-jours-titre">Programme daté automatiquement</h2>
                    <span class="activites-badge">{{ $nombreJours }} {{ $nombreJours === 1 ? 'jour' : 'jours' }}</span>
                </div>
            </div>

            <dl class="activites-summary">
                <div>
                    <dt>Début du programme</dt>
                    <dd><time datetime="{{ $dateDebutProgramme->toDateString() }}">{{ $dateDebutProgramme->format('d/m/Y') }}</time></dd>
                </div>
                <div>
                    <dt>Fin du programme</dt>
                    <dd><time datetime="{{ $dateFinProgramme->toDateString() }}">{{ $dateFinProgramme->format('d/m/Y') }}</time></dd>
                </div>
            </dl>

            <div class="transport-block-body">
                @forelse ($jours as $date => $jour)
                    @php
                        $trajet = $jour['trajets'] ?? null;
                        $trajetsExtra = $jour['trajets_extra'] ?? [];
                        $hotelId = $jour['hotel_id'] ?? null;
                        $hotel = $hotelId === null ? null : $hotelsParId->get($hotelId);
                    @endphp
                    <details class="transport-block" @if ($loop->first) open @endif>
                        <summary>
                            <span>Jour {{ $loop->iteration }}@if (filled($jour['titre'] ?? null)) — {{ $jour['titre'] }}@endif</span>
                            <small class="activites-muted block font-normal"><time datetime="{{ $date }}">{{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</time></small>
                        </summary>
                        @if (filled($trajet) || $trajetsExtra !== [] || $hotelId !== null)
                            <dl class="transport-block-body m-0">
                                @if (filled($trajet))
                                    <div>
                                        <dt class="text-sm font-semibold">Trajet</dt>
                                        <dd class="transport-detail-note m-0">{{ $trajet }}</dd>
                                    </div>
                                @endif
                                @if ($trajetsExtra !== [])
                                    <div>
                                        <dt class="text-sm font-semibold">Trajets extra</dt>
                                        <dd class="m-0">
                                            <ul class="grid list-none gap-2 p-0">
                                                @foreach ($trajetsExtra as $extra)
                                                    <li class="transport-detail-bar">
                                                        <span class="transport-detail-note">{{ $extra['trajet'] }}</span>
                                                        <span class="activites-badge">{{ $extra['inclus'] ? 'Inclus' : 'Non inclus' }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </dd>
                                    </div>
                                @endif
                                @if ($hotelId !== null)
                                    <div>
                                        <dt class="text-sm font-semibold">Hôtel</dt>
                                        <dd class="m-0">
                                            @if ($hotel !== null)
                                                {{ $hotel->nom }}@if (filled($hotel->ville)) · {{ $hotel->ville }}@endif
                                            @else
                                                Hôtel indisponible
                                            @endif
                                        </dd>
                                    </div>
                                @endif
                            </dl>
                        @else
                            <p>Aucun détail renseigné.</p>
                        @endif
                    </details>
                @empty
                    <p class="activites-muted">Aucune journée n’a été préparée pour ce groupe.</p>
                @endforelse
            </div>
        </section>

        @if (filled($voyage->programme_inclus) || filled($voyage->programme_non_inclus))
            <div class="activites-fields">
                @if (filled($voyage->programme_inclus))
                    <section @class(['transport-block', 'field-wide' => blank($voyage->programme_non_inclus)]) aria-labelledby="programme-inclus-titre">
                        <h2 id="programme-inclus-titre">Inclus</h2>
                        <p class="transport-detail-note">{{ $voyage->programme_inclus }}</p>
                    </section>
                @endif
                @if (filled($voyage->programme_non_inclus))
                    <section @class(['transport-block', 'field-wide' => blank($voyage->programme_inclus)]) aria-labelledby="programme-non-inclus-titre">
                        <h2 id="programme-non-inclus-titre">Non inclus</h2>
                        <p class="transport-detail-note">{{ $voyage->programme_non_inclus }}</p>
                    </section>
                @endif
            </div>
        @endif
    </section>
@endsection

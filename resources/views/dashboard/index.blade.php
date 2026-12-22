@extends('layouts.index')

@section('content')
    <div class="workspace-dashboard">
        <header class="dashboard-welcome" aria-labelledby="dashboard-title">
            <div>
                <p class="eyebrow">VUE D’ENSEMBLE</p>
                <h1 id="dashboard-title">{{ $firstName !== '' ? 'Bonjour, '.$firstName : 'Bienvenue' }}</h1>
                <p class="page-subtitle">Voici l’activité de votre espace de travail.</p>
            </div>
            <div class="dashboard-welcome-mark" aria-hidden="true">
                <span class="material-symbols-rounded">travel_explore</span>
            </div>
        </header>

        <section class="dashboard-stat-grid" aria-label="Statistiques générales">
            @foreach ($stats as $stat)
                <a class="dashboard-stat-card" href="{{ route($stat['route']) }}">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <span class="material-symbols-rounded">{{ $stat['icon'] }}</span>
                    </span>
                    <span class="dashboard-stat-copy">
                        <span>{{ $stat['label'] }}</span>
                        <strong>{{ number_format($stat['value']) }}</strong>
                    </span>
                    <span class="dashboard-stat-arrow material-symbols-rounded" aria-hidden="true">arrow_forward</span>
                </a>
            @endforeach
        </section>

        <div class="dashboard-panels-grid">
            <section class="dashboard-panel" aria-labelledby="upcoming-departures-title">
                <header class="dashboard-panel-heading">
                    <div>
                        <p class="eyebrow">CALENDRIER</p>
                        <h2 id="upcoming-departures-title">Prochains départs</h2>
                    </div>
                    <a href="{{ route('groupes.index') }}" class="dashboard-panel-link">
                        Voir les groupes
                        <span class="material-symbols-rounded" aria-hidden="true">arrow_forward</span>
                    </a>
                </header>

                @forelse ($upcomingDepartures as $groupe)
                    <article class="dashboard-list-row">
                        <div class="dashboard-date-chip">
                            <strong>{{ $groupe->date_depart?->format('d') }}</strong>
                            <span>{{ $groupe->date_depart?->translatedFormat('M') }}</span>
                        </div>
                        <div class="dashboard-list-copy">
                            <strong>{{ $groupe->nom }}</strong>
                            <span>
                                {{ $groupe->voyage?->nom ?? 'Voyage non défini' }}
                                @if (! $isDestinationScoped && $groupe->voyage?->destinationRelation)
                                    · {{ $groupe->voyage->destinationRelation->nom }}
                                @endif
                            </span>
                        </div>
                        <span class="dashboard-list-status">{{ $groupe->statut }}</span>
                    </article>
                @empty
                    <div class="dashboard-empty-state">
                        <span class="material-symbols-rounded" aria-hidden="true">event_busy</span>
                        <p>Aucun départ à venir.</p>
                    </div>
                @endforelse
            </section>
        </div>
    </div>
@endsection

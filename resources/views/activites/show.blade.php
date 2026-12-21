@extends('layouts.index')

@section('content')
    <section class="dossiers-overview activites-page" aria-labelledby="activites-title">
        <header class="dossiers-heading activites-heading">
            <div class="flex items-center gap-3">
                <span class="material-symbols-rounded activites-heading-icon icon-accent-violet" aria-hidden="true">confirmation_number</span>
                <div>
                    <h1 id="activites-title">Entrées &amp; Activités · {{ $fiche->pays }}</h1>
                    <p>{{ $fiche->groupe->voyage->nom }} · {{ $fiche->groupe->reference }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a class="button button-secondary" href="{{ route('activites.index', ['voyage_id' => $fiche->groupe->voyage_id, 'groupe_id' => $fiche->groupe_id]) }}">Retour au tableau</a>
                <a class="button activites-primary" href="{{ route('activites.edit', $fiche) }}">
                    <span class="material-symbols-rounded" aria-hidden="true">edit</span> Modifier
                </a>
            </div>
        </header>

        @if (session('success'))
            <p class="voyages-flash" role="status">{{ session('success') }}</p>
        @endif

        <dl class="activites-summary">
            <div><dt>Catégorie</dt><dd>{{ \App\Models\FicheActivites::CATEGORIES[$fiche->categorie] }}</dd></div>
            <div><dt>Effectif</dt><dd>{{ $fiche->nombre_personnes }} pers.</dd></div>
            <div><dt>Devise</dt><dd>{{ $fiche->devise }}</dd></div>
        </dl>

        <section class="activites-section" aria-labelledby="activites-detail">
            <h2 id="activites-detail">Tarifs des activités</h2>
            <div class="voyages-table-wrap" tabindex="0" role="region" aria-label="Détail des tarifs">
                <table class="voyages-table activites-table">
                    <thead>
                        <tr>
                            <th scope="col">Entrée</th>
                            <th scope="col" class="activites-montant">Initial / pers.</th>
                            <th scope="col" class="activites-montant">Final / pers.</th>
                            <th scope="col" class="activites-montant">Total initial</th>
                            <th scope="col" class="activites-montant">Total final</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($fiche->entrees as $entree)
                            <tr>
                                <th scope="row">{{ $entree->nom }}</th>
                                @foreach ([$entree->prix_initial, $entree->prix_final] as $prix)
                                    <td class="activites-montant">{{ $fiche->formatMontant(\App\Models\EntreeActivite::total($prix)) }}</td>
                                @endforeach
                                @foreach ([$entree->prix_initial, $entree->prix_final] as $prix)
                                    <td class="activites-montant">{{ $fiche->formatMontant(\App\Models\EntreeActivite::total($prix, $fiche->nombre_personnes)) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="activites-fields">
                <div class="activites-total"><span>Prix total initial</span><strong>{{ $fiche->formatMontant($totaux['initial'], 'En attente') }}</strong></div>
                <div class="activites-total"><span>Prix total final</span><strong>{{ $fiche->formatMontant($totaux['final'], 'En attente') }}</strong></div>
            </div>
        </section>
    </section>
@endsection

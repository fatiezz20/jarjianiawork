@php
    $contexteDetail = ['page' => $tarifs->currentPage()] + (request()->routeIs('hotels.show') ? ['origine' => 'fiche'] : ($filtres ?? []));
@endphp

<section class="voyages-list-panel hotels-tarifs" aria-label="Liste des tarifs hôteliers">
    <header class="voyages-list-heading">
        <div>
            <h2>Tarifs des hôtels</h2>
            <p>Prix par personne pour le séjour.</p>
        </div>
        <span class="dossiers-passenger-count">{{ $tarifs->total() }} tarif{{ $tarifs->total() === 1 ? '' : 's' }}</span>
    </header>

    @if ($tarifs->isEmpty())
        <div class="dossiers-empty-state">
            <span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">hotel</span>
            @if ($tarifs->total() > 0)
                <strong>Aucun tarif sur cette page</strong>
                <a class="button button-secondary" href="{{ $tarifs->url(1) }}">Revenir à la première page</a>
            @else
                <strong>Aucun tarif hôtelier à afficher</strong>
                <span>Ajoutez une période tarifaire ou élargissez les filtres.</span>
            @endif
        </div>
    @else
        <div class="voyages-table-wrap" tabindex="0" role="region" aria-label="Tarifs hôteliers, tableau à défilement horizontal">
            <table class="voyages-table hotels-table">
                <thead>
                    <tr>
                        <th scope="col">Voyage</th>
                        <th scope="col">Ville</th>
                        <th scope="col">Hôtel</th>
                        <th scope="col">Nuits</th>
                        <th scope="col">Saison</th>
                        @foreach (\App\Models\TarifHotel::CHAMBRES as $chambre)
                            <th scope="col" class="hotel-amount">{{ $chambre['label'] }}</th>
                        @endforeach
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tarifs as $tarif)
                        @php
                            $sejour = $tarif->voyageHotel;
                            $hotelRow = $sejour->hotel;
                            $prixSejour = $tarif->prixSejourParPersonne();
                        @endphp
                        <tr>
                            <td>{{ $sejour->voyage->nom }}</td>
                            <td>
                                {{ $hotelRow->ville }}
                                @if ($hotelRow->pays)<small class="hotel-secondary">{{ $hotelRow->pays }}</small>@endif
                            </td>
                            <th scope="row">
                                <a class="hotel-name" href="{{ route('hotels.show', $hotelRow) }}">{{ $hotelRow->nom }}</a>
                            </th>
                            <td>{{ $sejour->nombre_nuits }}</td>
                            <td>{{ \App\Models\TarifHotel::SAISONS[$tarif->saison] }}</td>
                            @foreach ($prixSejour as $prix)
                                <td class="hotel-amount">{{ str_replace('.', ',', $prix) }} {{ $tarif->devise }}</td>
                            @endforeach
                            <td>
                                <div class="voyages-row-actions">
                                    <a class="voyage-action voyage-action-view" href="{{ route('hotels.tarifs.show', ['tarif' => $tarif] + $contexteDetail) }}" aria-label="Voir le tarif de {{ $hotelRow->nom }}" title="Voir le tarif">
                                        <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                                    </a>
                                    <a class="voyage-action voyage-action-edit" href="{{ route('hotels.tarifs.edit', $tarif) }}" aria-label="Modifier le tarif de {{ $hotelRow->nom }}" title="Modifier le tarif">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                    </a>
                                    <form method="POST" action="{{ route('hotels.tarifs.destroy', $tarif) }}" onsubmit="return confirm('Supprimer cette période tarifaire ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="voyage-action voyage-action-delete" type="submit" aria-label="Supprimer le tarif de {{ $hotelRow->nom }}" title="Supprimer le tarif">
                                            <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $tarifs->onEachSide(1)->links('hotels.tarifs.pagination') }}
    @endif
</section>

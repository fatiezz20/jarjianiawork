    @forelse ($circuit as $jour)
        <section class="transport-block" aria-labelledby="jour-{{ $jour['id'] }}">
            @if ($jour['source_programme'] ?? false)
                <div class="transport-selects transport-devis-jour">
                    <div>
                        <h3 id="jour-{{ $jour['id'] }}">Jour {{ $jour['numero'] }} · {{ $jour['date'] }} {{ $jour['titre'] }}</h3>
                        @if (filled($jour['notes']))<p class="transport-detail-note">{{ $jour['notes'] }}</p>@endif
                    </div>
                    @if ($etat['type'] === 'initial' && ! $jour['extra_seulement'])
                        @include('transport.devis-prix-jour')
                    @endif
                </div>
            @else
                <h3 id="jour-{{ $jour['id'] }}">Jour {{ $jour['numero'] }} · {{ $jour['date'] }} {{ $jour['titre'] }}</h3>
                @if ($jour['etapes'] !== [])
                    <ol class="transport-etapes">
                        @foreach ($jour['etapes'] as $etape)
                            <li>
                                {{ $etape['horaire'] ? $etape['horaire'].' · ' : '' }}{{ $etape['nom'] }}
                                @if ($etape['description'])<p>{{ $etape['description'] }}</p>@endif
                            </li>
                        @endforeach
                    </ol>
                @endif
                @if ($jour['notes'])<p>{{ $jour['notes'] }}</p>@endif

                <div class="transport-selects">
                    @if ($etat['type'] === 'initial' && ! $jour['extra_seulement'])
                        @include('transport.devis-prix-jour')
                    @endif
                    <label class="field">Notes du transporteur pour ce jour
                        <textarea rows="2" maxlength="4000" name="jours[{{ $jour['id'] }}][notes]">{{ $valeurDevis('jours.'.$jour['id'].'.notes', $etat['prixJours']->get($jour['id'])?->notes) }}</textarea>
                    </label>
                </div>
            @endif

            @foreach ($jour['extras'] as $extra)
                <div class="transport-extra">
                    <strong>EXTRA · {{ $extra['description'] }}</strong>
                    <span>{{ $extra['date'] }}</span>
                    @if ($extra['itineraire'])<p>{{ $extra['itineraire'] }}</p>@endif
                    @if ($etat['extrasOuverts']->has($extra['id']))
                        <div class="transport-selects">
                            <label class="field">Prix proposé pour l’EXTRA
                                <input type="number" min="0" max="9999999999.9999" step="0.0001" name="extras[{{ $extra['id'] }}][prix]"
                                    data-prix-devise="extra" value="{{ $valeurDevis('extras.'.$extra['id'].'.prix', $etat['prixExtras']->get($extra['id'])?->prix_propose) }}">
                            </label>
                            <label class="field">Devise de l’EXTRA
                                <input maxlength="3" pattern="[A-Z]{3}" name="extras[{{ $extra['id'] }}][devise]" data-devise-extra
                                    value="{{ $valeurDevis('extras.'.$extra['id'].'.devise', $etat['prixExtras']->get($extra['id'])?->devise ?? $transport->devise) }}">
                            </label>
                        </div>
                    @endif
                </div>
            @endforeach
        </section>
    @empty
        <p>Aucune journée programmée.</p>
    @endforelse

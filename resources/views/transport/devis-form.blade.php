@php
    $modes = \App\Models\Transport::MODES;
    $mode = old('mode_tarification', $etat['mode']);
    if (! is_string($mode) || ! array_key_exists($mode, $modes)) {
        $mode = $etat['mode'];
    }
    $valeurDevis = function (string $champ, mixed $defaut = null): string {
        $valeur = old($champ, $defaut);

        return is_scalar($valeur) ? (string) $valeur : '';
    };
    $valeurPrestataire = fn (string $champ): string => $valeurDevis('infos_prestataire.'.$champ, $etat['infosPrestataire'][$champ] ?? null);
@endphp

<form method="POST" action="{{ $action }}" class="transport-block-body" data-devis-transport>
    @csrf
    <input type="hidden" name="type_devis" value="{{ $etat['type'] }}">
    <input type="hidden" name="brouillon_id" value="{{ $etat['brouillon']?->id }}">
    <input type="hidden" name="revision" value="{{ $etat['brouillon']?->revision ?? 0 }}">

    @if ($etat['type'] === 'initial')
        <section class="transport-block" aria-labelledby="devis-prestataire">
            <h3 id="devis-prestataire">Société et véhicule</h3>
            <div class="transport-selects">
                <label class="field">Nom de la société de transport
                    <input name="infos_prestataire[nom_societe]" maxlength="150" autocomplete="organization" value="{{ $valeurPrestataire('nom_societe') }}">
                </label>
                <label class="field">Type de véhicule
                    <select name="infos_prestataire[type_vehicule]">
                        <option value="">Sélectionner un type</option>
                        @foreach (\App\Models\Transport::VEHICULES as $type => $libelle)
                            <option value="{{ $type }}" @selected($valeurPrestataire('type_vehicule') === $type)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">Modèle du véhicule
                    <input name="infos_prestataire[modele_vehicule]" maxlength="120" value="{{ $valeurPrestataire('modele_vehicule') }}">
                </label>
                <label class="field">Année du véhicule
                    <input name="infos_prestataire[annee_vehicule]" type="number" min="1900" max="{{ now()->year + 1 }}" step="1" value="{{ $valeurPrestataire('annee_vehicule') }}">
                </label>
                <label class="field">Capacité (places)
                    <input name="infos_prestataire[capacite]" type="number" min="1" max="500" step="1" value="{{ $valeurPrestataire('capacite') }}">
                </label>
            </div>
        </section>

        <label class="field">Mode de tarification
            <select name="mode_tarification" data-mode-tarification>
                @foreach ($modes as $valeur => $libelle)
                    <option value="{{ $valeur }}" @selected($mode === $valeur)>{{ $libelle }}</option>
                @endforeach
            </select>
        </label>
        <label class="field" data-prix-mode="forfait" @if ($mode !== 'forfait') hidden @endif>
            Montant forfaitaire ({{ $transport->devise }})
            <input type="number" min="0" max="9999999999.9999" step="0.0001" name="prix_forfait"
                data-prix-devise="{{ $transport->devise }}" @disabled($mode !== 'forfait') value="{{ $valeurDevis('prix_forfait', $etat['source']?->prix_forfait) }}">
        </label>
    @endif

    @if (! ($saisieParLien ?? false))
        <section class="transport-block-body" aria-labelledby="devis-programme">
            <h3 id="devis-programme">Programme et tarifs</h3>
            @include('transport.circuit-lecture')
        </section>

        <label class="field">Remarques générales
            <textarea name="notes_generales" rows="3" maxlength="8000">{{ $valeurDevis('notes_generales', $etat['source']?->notes_generales) }}</textarea>
        </label>
    @elseif ($etat['type'] === 'initial')
        <section class="transport-block" aria-labelledby="devis-jours">
            <h3 id="devis-jours">Journées de la prestation</h3>
            @forelse (array_filter($circuit, fn (array $jour): bool => ! $jour['extra_seulement']) as $jour)
                <div class="transport-selects transport-devis-jour">
                    <div id="jour-{{ $jour['id'] }}">
                        <strong>Jour {{ $jour['numero'] }} · {{ $jour['date'] }}</strong>
                        @if (filled($jour['titre']))<br>{{ $jour['titre'] }}@endif
                        @if (($jour['source_programme'] ?? false) && filled($jour['notes']))
                            <p class="transport-detail-note">{{ $jour['notes'] }}</p>
                        @endif
                    </div>
                    @include('transport.devis-prix-jour')
                </div>
            @empty
                <p>Aucune journée programmée.</p>
            @endforelse
        </section>
    @endif

    <output data-total-transport role="status">En attente de devis</output>
    <div class="transport-inline">
        <button type="submit" class="button button-secondary" name="action" value="brouillon">Enregistrer le brouillon</button>
        <button type="submit" class="button button-primary" name="action" value="soumettre">Soumettre le devis</button>
    </div>
</form>
@include('transport.devis-calcul')

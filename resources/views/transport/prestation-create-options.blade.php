<div class="transport-create-step transport-create-step-divider">
    <fieldset class="transport-create-step">
        <legend x-text="libelleZone(prestation) ? 'Tarification — ' + libelleZone(prestation) : 'Tarification'">Tarification</legend>
        <label class="field">
            Mode de devis
            <select x-model="prestation.mode_tarification_prevu" required>
                <option value="">Choisir un mode</option>
                @foreach (\App\Models\Transport::MODES as $valeur => $libelle)
                    <option value="{{ $valeur }}">{{ $libelle }}</option>
                @endforeach
            </select>
        </label>
    </fieldset>

    <div class="transport-block-body">
        <template x-for="jour in joursDansLaPeriode(prestation)" :key="jour.date">
            <div class="transport-block transport-create-card">
                <div class="transport-price-day">
                    <div class="min-w-0 break-words">
                        <strong x-text="'Jour ' + jour.numero + (jour.titre ? ' — ' + jour.titre : '')"></strong>
                        <time class="block" :datetime="jour.date" x-text="libelleJour(jour.date)"></time>
                    </div>
                    <template x-if="prestation.mode_tarification_prevu === 'journalier'">
                        <label class="field">
                            <span x-text="prestation.devise ? 'Prix du jour (' + prestation.devise + ')' : 'Prix du jour'">Prix du jour</span>
                            <input type="number" min="0" max="9999999999.9999" step="0.0001" inputmode="decimal" x-model="jour.prix">
                        </label>
                    </template>
                </div>
                <template x-if="jour.trajet?.trim()">
                    <details data-transport-description>
                        <summary class="w-fit text-sm" :aria-label="'Description du jour ' + jour.numero">Description</summary>
                        <p class="transport-detail-note m-0 break-words text-sm" x-text="jour.trajet"></p>
                    </details>
                </template>
                <template x-if="Object.keys(jour.trajets_extra).length">
                    <details data-transport-trajets-extra>
                        <summary class="w-fit text-sm" :aria-label="'Trajets extra du jour ' + jour.numero">Trajets extra</summary>
                        <ul class="m-0 grid list-none gap-2 p-0 text-sm">
                            <template x-for="(trajetExtra, id) in jour.trajets_extra" :key="id">
                                <li class="grid min-w-0 items-center gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(7rem,10rem)]">
                                    <span class="transport-detail-note break-words" x-text="trajetExtra"></span>
                                    <label class="field">
                                        <span x-text="prestation.devise ? 'Prix du trajet extra (' + prestation.devise + ')' : 'Prix du trajet extra'">Prix du trajet extra</span>
                                        <input type="number" min="0" max="9999999999.9999" step="0.0001" inputmode="decimal" x-model="prestation.prix_trajets_extra[id]">
                                    </label>
                                </li>
                            </template>
                        </ul>
                    </details>
                </template>
            </div>
        </template>
        <p class="transport-muted" x-show="!groupe?.joursProgramme.length">Aucun programme enregistré pour ce groupe.</p>
        <p class="transport-muted" x-show="groupe?.joursProgramme.length && joursDansLaPeriode(prestation).length === 0">
            Aucune journée du programme dans la période de cette prestation.
        </p>
    </div>

    <template x-if="prestation.mode_tarification_prevu === 'forfait'">
        <label class="field">Montant global
            <input type="number" min="0" max="9999999999.9999" step="0.0001" inputmode="decimal"
                x-model="prestation.prix_forfait" :placeholder="prestation.devise ? 'Prix ' + String(prestation.devise).toUpperCase() : 'Prix'">
        </label>
    </template>

    <div class="transport-create-total" x-show="prestation.mode_tarification_prevu">
        <strong x-text="libelleZone(prestation) ? 'Total ' + libelleZone(prestation) : 'Total de la prestation'">Total de la prestation</strong>
        <output :class="{ 'transport-price-pending': totalPrestation(prestation) === 'En attente' }" x-text="totalPrestation(prestation)">En attente</output>
    </div>
</div>

<div class="transport-create-step transport-create-step-divider">
    <label class="field">
        <span x-text="prestation.devise ? 'Driver Tips — Facultatif (' + String(prestation.devise).toUpperCase() + ')' : 'Driver Tips — Facultatif'">Driver Tips — Facultatif</span>
        <input type="number" min="0.0001" max="9999999999.9999" step="0.0001" inputmode="decimal"
            x-model="prestation.pourboire" placeholder="Laisser vide si aucun">
    </label>

</div>

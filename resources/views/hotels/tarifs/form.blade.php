@php
    $valeur = function (string $champ, mixed $defaut = null): string {
        $value = old($champ, $defaut);

        return is_scalar($value) ? (string) $value : '';
    };
    $initial = [
        'mode' => $valeur('hotel_mode', ($hotels ?? collect())->isEmpty() ? 'nouveau' : 'existant'),
        'voyageId' => $valeur('voyage_id', $voyageId ?? ''),
        'hotelId' => $valeur('hotel_id', $hotelId ?? ''),
        'nuits' => $valeur('nombre_nuits', $nombreNuits),
        'debut' => $valeur('date_debut', $tarif->date_debut?->format('Y-m-d')),
        'devise' => $valeur('devise', $tarif->devise),
        'prix' => collect(array_keys(\App\Models\TarifHotel::CHAMBRES))->mapWithKeys(fn (string $champ): array => [$champ => $valeur($champ, $tarif->$champ)])->all(),
        'nuitsParHotel' => $nuitsParHotel ?? [],
    ];
    $prixPersistes = $tarif->exists ? $tarif->prixSejourParPersonne() : [];
@endphp

<form method="POST" action="{{ $action }}" class="voyages-list-panel voyages-form" x-data="hotelTarifForm(@js($initial))">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <fieldset class="hotel-form-section">
        <legend>Voyage et période</legend>
        <div class="voyages-form-grid">
            @if (!$tarif->exists)
                <div class="field">
                    <label for="tarif-voyage">Voyage</label>
                    <select id="tarif-voyage" name="voyage_id" x-model="voyageId" required>
                        <option value="">Choisir un voyage</option>
                        @foreach ($voyages as $voyage)
                            <option value="{{ $voyage->id }}" @selected($initial['voyageId'] === $voyage->id)>{{ $voyage->nom }} — {{ $voyage->destination }}</option>
                        @endforeach
                    </select>
                    @error('voyage_id') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
                </div>
            @endif
            <div class="field">
                <label for="tarif-saison">Saison</label>
                <select id="tarif-saison" name="saison" required>
                    <option value="">Choisir une saison</option>
                    @foreach (\App\Models\TarifHotel::SAISONS as $value => $label)
                        <option value="{{ $value }}" @selected($valeur('saison', $tarif->saison) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('saison') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="tarif-date-debut">Date de début de validité</label>
                <input id="tarif-date-debut" name="date_debut" type="date" value="{{ $initial['debut'] }}" x-model="debut" required>
                @error('date_debut') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="tarif-date-fin">Date de fin de validité</label>
                <input id="tarif-date-fin" name="date_fin" type="date" value="{{ $valeur('date_fin', $tarif->date_fin?->format('Y-m-d')) }}" :min="debut || null" required>
                @error('date_fin') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="hotel-form-section">
        <legend>Hôtel et nuits</legend>
        @if (!$tarif->exists)
            <div class="field">
                <label for="hotel-mode">Fiche hôtel</label>
                <select id="hotel-mode" name="hotel_mode" x-model="mode" required>
                    @if ($hotels->isNotEmpty())
                        <option value="existant" @selected($initial['mode'] === 'existant')>Choisir un hôtel enregistré</option>
                    @endif
                    <option value="nouveau" @selected($initial['mode'] === 'nouveau')>Créer une fiche hôtel</option>
                </select>
                @error('hotel_mode') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </div>

            @if ($hotels->isNotEmpty())
                <div class="field" x-show="mode === 'existant'" x-cloak>
                    <label for="hotel-existant">Hôtel enregistré</label>
                    <select id="hotel-existant" name="hotel_id" x-model="hotelId" :disabled="mode !== 'existant'" :required="mode === 'existant'">
                        <option value="">Choisir un hôtel</option>
                        @foreach ($hotels as $hotelOption)
                            <option value="{{ $hotelOption->id }}" @selected($initial['hotelId'] === $hotelOption->id)>
                                {{ $hotelOption->nom }} — {{ $hotelOption->ville }}{{ $hotelOption->pays ? ', '.$hotelOption->pays : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('hotel_id') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
                </div>
            @endif

            <fieldset x-show="mode === 'nouveau'" x-cloak :disabled="mode !== 'nouveau'" @disabled($initial['mode'] !== 'nouveau')>
                @include('hotels.hotel-fields', ['prefix' => 'hotel', 'hotel' => null])
                @error('hotel') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </fieldset>
        @endif
        <div class="field hotel-nights">
            <label for="nombre_nuits">Nombre de nuits</label>
            <input id="nombre_nuits" name="nombre_nuits" type="number" min="1" max="65535" step="1" value="{{ $initial['nuits'] }}" x-model="nuits" aria-describedby="hotel-nights-help" required>
            <small id="hotel-nights-help">Le nombre de nuits s’applique à toutes les périodes de cet hôtel pour ce voyage.</small>
            @error('nombre_nuits') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
        </div>
    </fieldset>

    <fieldset class="hotel-form-section">
        <legend>Tarifs des chambres</legend>
        <div class="field hotel-currency">
            <label for="devise">Devise à trois lettres</label>
            <input id="devise" name="devise" type="text" maxlength="3" minlength="3" pattern="[A-Za-z]{3}" placeholder="EUR" value="{{ $initial['devise'] }}" x-model="devise" required>
            @error('devise') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
        </div>
        <div class="hotel-price-grid">
            @foreach (\App\Models\TarifHotel::CHAMBRES as $champ => $chambre)
                <div class="field">
                    <label for="{{ $champ }}">Chambre {{ $chambre['label'] }} / nuit</label>
                    <input id="{{ $champ }}" name="{{ $champ }}" type="number" inputmode="decimal" min="0" max="9999999999.99" step="0.01" value="{{ $initial['prix'][$champ] }}" x-model="prix.{{ $champ }}" required>
                    @error($champ) <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
                    <div class="hotel-price-preview">
                        <span>Par personne pour le séjour</span>
                        <output for="nombre_nuits {{ $champ }} devise" x-text="prixSejour('{{ $champ }}', {{ $chambre['occupation'] }})">{{ isset($prixPersistes[$champ]) ? str_replace('.', ',', $prixPersistes[$champ]).' '.$tarif->devise : '—' }}</output>
                    </div>
                </div>
            @endforeach
        </div>
    </fieldset>

    <fieldset class="hotel-form-section">
        <legend>Tarifs enfants</legend>
        <p class="hotel-description">Saisissez le prix par enfant pour le séjour. Indiquez 0 si le séjour est gratuit.</p>
        <div class="hotel-price-grid">
            @foreach (\App\Models\TarifHotel::TARIFS_ENFANTS as $champ => $label)
                <div class="field">
                    <label for="{{ $champ }}">{{ $label }}</label>
                    <input id="{{ $champ }}" name="{{ $champ }}" type="number" inputmode="decimal" min="0" max="9999999999.99" step="0.01" value="{{ $valeur($champ, $tarif->$champ) }}">
                    @error($champ) <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
                </div>
            @endforeach
        </div>
    </fieldset>

    <fieldset class="hotel-form-section">
        <legend>Taxe et conditions</legend>
        <div class="voyages-form-grid">
            <div class="field">
                <label for="taxe">Taxe</label>
                <input id="taxe" name="taxe" type="number" inputmode="decimal" min="0" max="9999999999.99" step="0.01" value="{{ $valeur('taxe', $tarif->taxe) }}">
                @error('taxe') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="unite_taxe">Unité de la taxe</label>
                <input id="unite_taxe" name="unite_taxe" type="text" maxlength="255" placeholder="Par personne et par nuit" value="{{ $valeur('unite_taxe', $tarif->unite_taxe) }}">
                @error('unite_taxe') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field field-wide">
                <label for="tarif-notes">Notes et conditions</label>
                <textarea id="tarif-notes" name="notes" maxlength="16000" rows="3">{{ $valeur('notes', $tarif->notes) }}</textarea>
                @error('notes') <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
            </div>
        </div>
    </fieldset>

    <div class="voyages-form-actions">
        <button class="button button-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span> Enregistrer</button>
        <a class="button button-secondary" href="{{ $cancelUrl }}">Annuler</a>
    </div>
</form>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('hotelTarifForm', initial => ({
            ...initial,

            init() {
                ['mode', 'voyageId', 'hotelId'].forEach(champ => {
                    this.$watch(champ, () => {
                        const nuits = this.nuitsParHotel[this.voyageId]?.[this.hotelId];

                        if (this.mode === 'existant' && nuits !== undefined) {
                            this.nuits = nuits;
                        }
                    });
                });
            },

            prixSejour(champ, occupation) {
                const nuits = String(this.nuits);
                const prix = String(this.prix[champ]).trim().replace(',', '.');

                if (!/^\d+$/.test(nuits) || !/^(?:\d+(?:\.\d{0,2})?|\.\d{1,2})$/.test(prix)) {
                    return '—';
                }

                const nombreNuits = BigInt(nuits);
                const [unites, centimes = ''] = prix.split('.');
                const prixNuit = BigInt(unites || '0') * 100n + BigInt(centimes.padEnd(2, '0'));

                if (nombreNuits < 1n || nombreNuits > 65535n || prixNuit > 999999999999n) {
                    return '—';
                }

                const personnes = BigInt(occupation);
                const total = (prixNuit * nombreNuits + personnes / 2n) / personnes;
                const decimal = String(total / 100n) + ',' + String(total % 100n).padStart(2, '0');
                const devise = String(this.devise).trim().toUpperCase();

                return /^[A-Z]{3}$/.test(devise) ? decimal + ' ' + devise : decimal;
            },
        }));
    });
</script>

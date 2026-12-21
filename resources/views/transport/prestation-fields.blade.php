<div class="transport-block-body">
    @unless ($estEdition)
        @include('transport.prestation-create-options')
    @endunless

    <fieldset class="{{ $estEdition ? 'transport-block transport-edit-section' : ($prestationUnique ? 'transport-block' : 'transport-create-step') }}">
        <legend>{{ $prestationUnique ? 'Pays et villes couverts' : 'Villes couvertes' }}</legend>
        <template x-for="(zone, index) in prestation.zones" :key="zone.cle">
            <div class="transport-selects">
                @if ($prestationUnique)
                    <label class="field">
                        <span x-text="index === 0 ? 'Pays de départ' : 'Pays couvert'">Pays de départ</span>
                        <input x-model="zone.pays" maxlength="100" required>
                    </label>
                @endif
                <label class="field">
                    <span x-text="index === 0 ? 'Ville de départ' : 'Ville couverte'">Ville de départ</span>
                    <input x-model="zone.ville" maxlength="100"
                        @unless ($prestationUnique) :required="index > 0 || pays.mode === 'plusieurs'" @endunless>
                </label>
                <div class="self-end" x-show="prestation.zones.length > 1">
                    <button class="button button-secondary transport-delete" type="button" @click="prestation.zones.splice(index, 1)">Retirer cette zone</button>
                </div>
            </div>
        </template>
        <div>
            <button class="button button-secondary" type="button" @click="ajouterZone(prestation)" :disabled="prestation.zones.length >= 30">
                <span class="material-symbols-rounded" aria-hidden="true">add</span>
                {{ $prestationUnique ? 'Ajouter une ville ou un pays couvert' : 'Ajouter une ville couverte' }}
            </button>
        </div>
    </fieldset>

    <div class="{{ $estEdition ? 'transport-block transport-edit-section' : 'transport-block-body' }}">
        @if ($estEdition)<h2>Transporteur</h2>@endif
        <label class="field">
            Agence de transport
            <select x-model="prestation.transporteur_id">
                <option value="">À renseigner plus tard</option>
                @foreach ($transporteurs as $agence)
                    <option value="{{ $agence->id }}">{{ $agence->nom }}</option>
                @endforeach
                <option value="nouveau">Saisir une nouvelle agence</option>
            </select>
        </label>
        <template x-if="prestation.transporteur_id === 'nouveau'">
            <div class="transport-block-body">
                <label class="field">Nom de l’agence de transport
                    <input x-model="prestation.nouveau_transporteur.nom" placeholder="Nom du transporteur" maxlength="150" required>
                </label>
                @if ($estEdition)
                    <div class="transport-selects">
                        <label class="field">WhatsApp <input type="tel" x-model="prestation.nouveau_transporteur.whatsapp" maxlength="50"></label>
                        <label class="field">Téléphone <input type="tel" x-model="prestation.nouveau_transporteur.telephone" maxlength="50"></label>
                        <label class="field">Email <input type="email" x-model="prestation.nouveau_transporteur.email" maxlength="255"></label>
                        <label class="field">Nom du contact <input x-model="prestation.nouveau_transporteur.contact_nom" maxlength="150"></label>
                    </div>
                @else
                    <label class="field">WhatsApp <input type="tel" x-model="prestation.nouveau_transporteur.whatsapp" maxlength="50"></label>
                @endif
            </div>
        </template>
    </div>

    <div class="transport-selects {{ $estEdition ? 'transport-edit-section' : '' }}">
        @if ($estEdition)<h2 class="field-wide">Dates, véhicule et tarification</h2>@endif
        <label class="field">Début de prestation
            <input type="date" x-model="prestation.date_debut" required>
        </label>
        <label class="field">Fin de prestation
            <input type="date" x-model="prestation.date_fin" :min="prestation.date_debut" required>
        </label>
        <label class="field">
            Type de véhicule
            <select x-model="prestation.type_vehicule">
                <option value="">Choisir un véhicule</option>
                @foreach (\App\Models\Transport::VEHICULES as $valeur => $libelle)
                    <option value="{{ $valeur }}">{{ $libelle }}</option>
                @endforeach
            </select>
        </label>
        <div class="transport-selects transport-vehicle-model">
            <label class="field">Modèle <input x-model="prestation.modele_vehicule" placeholder="Ex. Mercedes" maxlength="120"></label>
            <label class="field">Année <input type="number" min="1900" max="{{ now()->year + 1 }}" x-model="prestation.annee_vehicule" placeholder="2025"></label>
        </div>
        <label class="field">Capacité (places) <input type="number" min="1" max="500" x-model="prestation.capacite"></label>
        <label class="field">
            Devise
            <select x-model="prestation.devise" required @disabled($estEdition && ($tarificationVerrouillee || ($deviseVerrouillee ?? false)))>
                <option value="">Choisir une devise</option>
                <template x-for="devise in devises" :key="devise">
                    <option :value="devise" x-text="devise"></option>
                </template>
            </select>
        </label>
        @if ($estEdition)
            <label class="field">
                Mode de tarification
                <select x-model="prestation.mode_tarification_prevu" required @disabled($tarificationVerrouillee)>
                    <option value="">Choisir le mode</option>
                    @foreach (\App\Models\Transport::MODES as $valeur => $libelle)
                        <option value="{{ $valeur }}">{{ $libelle }}</option>
                    @endforeach
                </select>
            </label>
            @if ($tarificationVerrouillee)
                <p class="field-wide transport-cost-note">Le mode de tarification et la devise sont fixés par le devis enregistré.</p>
            @elseif ($deviseVerrouillee ?? false)
                <p class="field-wide transport-cost-note">La devise est fixée par les prix des trajets extra enregistrés.</p>
            @endif
        @endif
    </div>
</div>

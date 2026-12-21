<template x-for="(extra, position) in jour.extras" :key="extra.cle">
    <div class="transport-extra">
        <div class="transport-inline">
            <strong x-text="'Extra ' + (position + 1)"></strong>
            <button type="button" class="icon-button transport-delete" @click="jour.extras.splice(position, 1)"
                :aria-label="'Retirer l’extra ' + (position + 1)">
                <span class="material-symbols-rounded" aria-hidden="true">delete</span>
            </button>
        </div>
        <div class="transport-selects">
            <label class="field">
                Description de l’extra
                <input type="text" x-model="extra.description" maxlength="255" required>
            </label>
            <label class="field">
                <span x-text="prestation.devise ? 'Prix de l’extra (' + prestation.devise + ')' : 'Prix de l’extra'">Prix de l’extra</span>
                <input type="number" min="0" max="9999999999.9999" step="0.0001" inputmode="decimal" x-model="extra.prix">
            </label>
        </div>
    </div>
</template>
<div>
    <button type="button" class="button button-secondary" @click="ajouterExtraInitial(prestation, jour)"
        :disabled="nombreExtras(prestation) >= 200">
        <span class="material-symbols-rounded" aria-hidden="true">add</span>
        Ajouter un extra
    </button>
</div>

document.addEventListener('alpine:init', () => {
    Alpine.data('dateProgramme', (groupes, groupeId, date) => ({
        groupeId,
        date,
        datesSaisies: {},

        get groupe() {
            return groupes.find(groupe => groupe.id === this.groupeId);
        },

        selectionnerGroupe(id) {
            if (this.groupe) this.datesSaisies[this.groupeId] = this.date;

            this.groupeId = id;
            this.date = this.datesSaisies[id] ?? this.groupe?.date ?? '';
        },
    }));

    Alpine.data('editionProgramme', (jours, ajouterAuChargement = false) => ({
        jours,
        prochaineCle: jours.length,

        init() {
            if (ajouterAuChargement) this.ajouterJour();
        },

        ajouterJour() {
            if (this.jours.length >= 100) return;

            const cle = this.prochaineCle++;
            this.jours.push({ cle, titre: '', description: '' });
            this.$nextTick(() => this.focusTitre(cle));
        },

        retirerJour(index) {
            this.jours.splice(index, 1);
            this.$nextTick(() => {
                const jour = this.jours[index] ?? this.jours.at(-1);

                if (jour) {
                    this.focusTitre(jour.cle);
                } else {
                    this.$refs.ajouterJour.focus();
                }
            });
        },

        focusTitre(cle) {
            document.getElementById(`programme-jour-${cle}-titre`)?.focus();
        },
    }));
});

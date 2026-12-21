document.addEventListener('alpine:init', () => {
    const texte = valeur => ['string', 'number'].includes(typeof valeur) ? String(valeur) : '';
    const lirePrix = valeur => {
        const saisie = valeur.trim();
        if (!/^\d{1,8}([.,]\d{1,2})?$/.test(saisie)) return null;

        const [entier, decimales = ''] = saisie.split(/[.,]/);
        return BigInt(entier) * 100n + BigInt(decimales.padEnd(2, '0'));
    };

    Alpine.data('activitesForm', configuration => ({
        ...configuration,
        prochainId: 0,

        init() {
            this.voyageId = texte(this.voyageId);
            this.groupeId = texte(this.groupeId);
            this.devise = texte(this.devise);
            this.nombrePersonnes = texte(this.nombrePersonnes);
            this.entrees = Object.values(this.entrees ?? {}).slice(0, this.maximumEntrees).map(entree => this.creerEntree(entree));

            if (!this.groupesDuVoyage.some(groupe => groupe.id === this.groupeId)) this.groupeId = '';
            if (this.entrees.length === 0) this.ajouterEntree();
        },

        get groupesDuVoyage() {
            return Object.hasOwn(this.groupes, this.voyageId) ? this.groupes[this.voyageId] : [];
        },

        get effectif() {
            if (!/^\d+$/.test(this.nombrePersonnes)) return null;
            const effectif = Number(this.nombrePersonnes);
            return effectif > 0 && effectif <= this.maximumPersonnes ? effectif : null;
        },

        creerEntree(entree) {
            return {
                id: ++this.prochainId,
                nom: texte(entree?.nom),
                prix_initial: texte(entree?.prix_initial),
                prix_final: texte(entree?.prix_final),
            };
        },

        ajouterEntree(focus = false) {
            if (this.entrees.length >= this.maximumEntrees) return;
            const entree = this.creerEntree();
            this.entrees.push(entree);

            if (focus) this.$nextTick(() => document.getElementById(`activites-nom-${entree.id}`)?.focus());
        },

        retirerEntree(id) {
            const position = this.entrees.findIndex(entree => entree.id === id);
            this.entrees = this.entrees.filter(entree => entree.id !== id);

            if (this.entrees.length === 0) {
                this.ajouterEntree(true);
                return;
            }

            const prochaineEntree = this.entrees[position] ?? this.entrees.at(-1);
            this.$nextTick(() => document.getElementById(`activites-nom-${prochaineEntree.id}`)?.focus());
        },

        aUnPrix(entree) {
            return Boolean(entree.prix_initial.trim() || entree.prix_final.trim());
        },

        totalEntree(prix) {
            const montant = lirePrix(prix);
            return montant === null || this.effectif === null ? null : montant * BigInt(this.effectif);
        },

        totalFiche(champ) {
            const lignes = this.entrees.filter(entree => entree.nom.trim() || this.aUnPrix(entree));
            if (lignes.length === 0) return null;

            let total = 0n;
            for (const entree of lignes) {
                const montant = this.totalEntree(entree[champ]);
                if (!entree.nom.trim() || montant === null) return null;
                total += montant;
            }

            return total;
        },

        formater(centimes, valeurManquante = '—') {
            if (centimes === null) return valeurManquante;

            const entier = (centimes / 100n).toLocaleString('fr-FR');
            const decimales = String(centimes % 100n).padStart(2, '0');
            return `${entier},${decimales}${this.devise ? ' ' + this.devise : ''}`;
        },
    }));
});

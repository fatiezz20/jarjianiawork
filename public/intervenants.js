document.addEventListener('alpine:init', () => {
    const devisesCourantes = ['MAD', 'EUR', 'USD', 'AED', 'GBP', 'MYR', 'SAR', 'SGD', 'THB', 'TRY', 'VND', 'XOF'];
    const devisesInternationales = Intl.supportedValuesOf?.('currency') ?? [];
    const millisecondesParJour = 86400000;
    const formatDate = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeZone: 'UTC' });
    const valeurPrix = valeur => typeof valeur === 'string' || typeof valeur === 'number' ? String(valeur).trim() : '';
    const enCentimes = valeur => {
        const prix = valeurPrix(valeur);
        if (!/^\d{1,8}([.,]\d{1,2})?$/.test(prix)) return null;

        const [entier, decimales = ''] = prix.split(/[.,]/);
        return BigInt(entier) * 100n + BigInt(decimales.padEnd(2, '0'));
    };
    const formaterTotal = (total, devise) => `${(total / 100n).toLocaleString('fr-FR')},${String(total % 100n).padStart(2, '0')} ${devise}`;

    Alpine.data('intervenantForm', configuration => ({
        ...configuration,
        nombreJoursManuel: false,
        deviseManuelle: false,
        dateDebutManuelle: false,
        dateFinManuelle: false,

        init() {
            if (!this.groupesDuVoyage.some(groupe => groupe.id === this.groupeId)) this.groupeId = '';

            this.dateDebutManuelle = Boolean(this.dateDebut);
            this.dateFinManuelle = Boolean(this.dateFin);
            this.actualiserDatesProgramme();
            this.preparerPrixProgramme(this.prixProgramme);
            this.nombreJoursManuel = Boolean(this.nombreJours) && Number(this.nombreJours) !== this.maximumJours;
            this.deviseManuelle = Boolean(this.devise && this.devise !== this.transportSelectionne?.devise);
            this.actualiserTransport();
            this.actualiserNombreJours();
        },

        get groupesDuVoyage() {
            return Object.hasOwn(this.groupes, this.voyageId) ? this.groupes[this.voyageId] : [];
        },

        get transportsDuGroupe() {
            return Object.hasOwn(this.transports, this.groupeId) ? this.transports[this.groupeId] : [];
        },

        get programmeDuGroupe() {
            return Object.hasOwn(this.programmes, this.groupeId) ? this.programmes[this.groupeId] : [];
        },

        get tarificationProgramme() {
            return this.mode === 'journalier' && this.programmeDuGroupe.length > 0;
        },

        get joursDuProgramme() {
            if (!this.dateDebut || !this.dateFin) return [];

            return this.programmeDuGroupe.filter(jour => this.dateDebut <= jour.date && jour.date <= this.dateFin);
        },

        get saisiesProgramme() {
            return this.joursDuProgramme.flatMap(jour => {
                const tarifs = this.prixProgramme[jour.date];

                return [tarifs.prix, ...Object.values(tarifs.extras)];
            });
        },

        get tarifHistoriqueActif() {
            return this.tarificationProgramme && this.tarifHistorique?.groupe === this.groupeId
                && !this.saisiesProgramme.some(Boolean);
        },

        get nombreJoursHistoriques() {
            return Math.min(Number(this.tarifHistorique?.nombreJours ?? this.maximumJours), this.maximumJours);
        },

        get prixSaisi() {
            if (this.mode === 'inclus') return false;
            if (!this.tarificationProgramme) return Boolean(this.prix);

            return this.saisiesProgramme.some(Boolean);
        },

        get guideTransport() {
            return this.type === 'guide' && this.origine === 'transport';
        },

        get transportSelectionne() {
            if (!this.guideTransport) return null;

            return this.transportsDuGroupe.find(transport => transport.id === this.transportId) ?? null;
        },

        get devises() {
            const codeTransport = this.transportSelectionne?.devise;
            const disponibles = [codeTransport, this.devise, ...devisesCourantes, ...devisesInternationales];
            return [...new Set(disponibles.filter(code => /^[A-Z]{3}$/.test(code)))];
        },

        get maximumJours() {
            const debut = Date.parse(`${this.dateDebut}T00:00:00Z`);
            const fin = Date.parse(`${this.dateFin}T00:00:00Z`);
            const jours = (fin - debut) / millisecondesParJour + 1;
            return jours > 0 ? Math.min(jours, 65535) : 0;
        },

        get libelleTotal() {
            if (this.mode === 'inclus') return 'Inclus dans le prix du transport';
            const devise = this.tarifHistoriqueActif ? this.tarifHistorique.devise : this.devise;
            if (!/^[A-Z]{3}$/.test(devise)) return 'En attente';

            if (this.tarificationProgramme && !this.tarifHistoriqueActif) {
                const montants = this.saisiesProgramme.map(enCentimes);
                const renseignes = montants.filter(montant => montant !== null);
                if (!renseignes.length) return 'En attente';

                const total = renseignes.reduce((somme, montant) => somme + montant, 0n);
                const provisoire = renseignes.length < montants.length ? ' · Provisoire' : '';

                return formaterTotal(total, devise) + provisoire;
            }

            const prix = enCentimes(this.tarifHistoriqueActif ? this.tarifHistorique.prix : this.prix);
            if (prix === null) return 'En attente';

            const jours = this.tarifHistoriqueActif ? this.nombreJoursHistoriques : Number(this.nombreJours || this.maximumJours);
            if (this.mode === 'journalier' && (!Number.isInteger(jours) || jours < 1 || jours > this.maximumJours)) return 'En attente';

            return formaterTotal(prix * BigInt(this.mode === 'journalier' ? jours : 1), devise);
        },

        changerVoyage(voyageId) {
            this.voyageId = voyageId;
            this.changerGroupe('');
        },

        changerGroupe(groupeId) {
            this.groupeId = groupeId;
            if (this.programmeDuGroupe.length) {
                this.dateDebutManuelle = false;
                this.dateFinManuelle = false;
            }
            this.preparerPrixProgramme();
            this.actualiserDatesProgramme();
            this.actualiserNombreJours();
            this.changerTransport('');
        },

        changerTransport(transportId) {
            this.transportId = transportId;
            this.actualiserTransport();
        },

        actualiserTransport() {
            const transport = this.transportSelectionne;
            if (!transport) {
                this.transportId = '';
                if (this.mode === 'inclus') this.mode = 'journalier';
            }

            if (!this.deviseManuelle) this.devise = transport?.devise ?? '';
        },

        actualiserNombreJours() {
            if (!this.nombreJoursManuel) this.nombreJours = this.maximumJours ? String(this.maximumJours) : '';
        },

        actualiserDatesProgramme() {
            if (!this.dateDebutManuelle) this.dateDebut = this.programmeDuGroupe[0]?.date ?? '';
            if (!this.dateFinManuelle) this.dateFin = this.programmeDuGroupe.at(-1)?.date ?? '';
        },

        preparerPrixProgramme(saisie = {}) {
            this.prixProgramme = Object.fromEntries(this.programmeDuGroupe.map(jour => {
                const tarifs = saisie?.[jour.date];
                const extras = Object.fromEntries(Object.keys(jour.trajets_extra).map(cle => [cle, valeurPrix(tarifs?.extras?.[cle])]));

                return [jour.date, { prix: valeurPrix(tarifs?.prix), extras }];
            }));
        },

        libelleJour(date) {
            return formatDate.format(new Date(`${date}T00:00:00Z`));
        },

        donneesProgramme() {
            if (!this.tarificationProgramme) return '';

            const jours = this.joursDuProgramme.map(jour => {
                const tarifs = this.prixProgramme[jour.date];
                const extras = Object.fromEntries(Object.entries(tarifs.extras).filter(([, prix]) => Boolean(prix)));

                return [jour.date, { prix: tarifs.prix || null, extras }];
            });

            return JSON.stringify(Object.fromEntries(jours));
        },
    }));
});

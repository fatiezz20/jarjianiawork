document.addEventListener('alpine:init', () => {
    const serialiser = valeur => JSON.stringify(valeur, (_, champ) => typeof champ === 'string' ? champ.trim() || null : champ);
    const texte = valeur => typeof valeur === 'string' ? valeur.trim() : '';
    const devisesCourantes = [
        'MAD', 'EUR', 'USD', 'MYR', 'SGD', 'AZN', 'AED', 'SAR', 'GBP', 'TRY', 'THB', 'IDR', 'VND',
        'CNY', 'JPY', 'INR', 'QAR', 'OMR', 'KWD', 'JOD', 'EGP', 'TND', 'CHF', 'CAD', 'AUD', 'XOF',
    ];
    const devisesDisponibles = Intl.supportedValuesOf?.('currency') ?? [];
    const formatJour = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeZone: 'UTC' });
    const dateMillis = date => Date.parse(date + 'T00:00:00Z');
    const montantEnUnites = valeur => {
        if (!/^\d{1,10}(\.\d{1,4})?$/.test(String(valeur))) return null;
        const [entier, decimales = ''] = String(valeur).split('.');
        return BigInt(entier) * 10000n + BigInt(decimales.padEnd(4, '0'));
    };
    const formatTotal = montants => {
        const total = montants.reduce((somme, montant) => somme + montant, 0n);
        const decimales = String(total % 10000n).padStart(4, '0').replace(/0+$/, '').padEnd(2, '0');
        return (total / 10000n).toLocaleString('fr-FR') + ',' + decimales;
    };
    let prochainId = 0;
    const identifiant = () => ++prochainId;

    Alpine.data('transportForm', configuration => ({
        ...configuration,
        portee: '',
        prestationUnique: null,
        paysMultiples: [],

        init() {
            this.prestationUnique = this.prestationVide(this.paysInitial);
            this.prestationsInitiales = this.prestationsInitiales.filter(prestation => Array.isArray(prestation?.zones) && prestation.zones[0]);

            if (this.prestationsInitiales.length > 0 && this.organisation === 'unique') {
                this.prestationUnique = this.prestationExistante(this.prestationsInitiales[0]);
            } else if (this.prestationsInitiales.length > 0) {
                const parPays = new Map();

                for (const prestation of this.prestationsInitiales) {
                    const nom = prestation.zones[0].pays;
                    if (!parPays.has(nom)) parPays.set(nom, this.paysVide(nom));
                    parPays.get(nom).prestations.push(this.prestationExistante(prestation));
                }

                this.paysMultiples = [...parPays.values()];
                this.portee = this.paysMultiples.length > 1 ? 'plusieurs' : 'un';

                for (const pays of this.paysMultiples) {
                    pays.mode = pays.prestations.length > 1 ? 'plusieurs' : 'unique';
                }
            } else if (this.organisation === 'multiple') {
                this.changerPortee('un');
            }

            this.$watch('groupeId', () => this.actualiserDates());
        },

        get groupes() {
            return this.voyages.find(voyage => voyage.id === this.voyageId)?.groupes ?? [];
        },

        get groupe() {
            return this.groupes.find(groupe => groupe.id === this.groupeId);
        },

        get datesProgramme() {
            const jours = this.groupe?.joursProgramme ?? [];

            return {
                date_debut: jours[0]?.date ?? this.groupe?.debut ?? '',
                date_fin: jours.at(-1)?.date ?? this.groupe?.fin ?? '',
            };
        },

        get prestation() {
            return this.prestationUnique;
        },

        get devises() {
            const devisesEnregistrees = this.prestationsInitiales
                .map(prestation => texte(prestation.devise).toUpperCase())
                .filter(devise => /^[A-Z]{3}$/.test(devise));

            return [...new Set([...devisesCourantes, ...devisesDisponibles, ...devisesEnregistrees])];
        },

        changerVoyage(voyageId) {
            this.voyageId = voyageId;
            this.groupeId = this.groupes[0]?.id ?? '';
        },

        actualiserDates() {
            const prestations = [this.prestationUnique, ...this.paysMultiples.flatMap(pays => pays.prestations)];

            for (const prestation of prestations) {
                Object.assign(prestation, this.datesProgramme);
                if (!prestation.mode_tarification_prevu && this.groupe?.joursProgramme.length) {
                    prestation.mode_tarification_prevu = 'journalier';
                }
                prestation.jours = [];
                prestation.prix_trajets_extra = {};
                this.actualiserJours(prestation);
            }
        },

        prestationVide(pays = '') {
            const prestation = {
                cle: identifiant(),
                transporteur_id: '',
                nouveau_transporteur: {},
                zones: [{ pays, ville: '', cle: identifiant() }],
                ...this.datesProgramme,
                type_vehicule: '',
                modele_vehicule: '',
                annee_vehicule: '',
                capacite: '',
                devise: '',
                mode_tarification_prevu: this.groupe?.joursProgramme.length ? 'journalier' : '',
                prix_forfait: '',
                pourboire: '',
                jours: [],
                prix_trajets_extra: {},
            };

            this.actualiserJours(prestation);
            return prestation;
        },

        prestationExistante(saisie) {
            const jours = Array.isArray(saisie.jours) ? saisie.jours.filter(jour => typeof jour?.date === 'string') : [];
            const prestation = {
                ...this.prestationVide(),
                ...saisie,
                transporteur_id: saisie.transporteur_id || (saisie.nouveau_transporteur ? 'nouveau' : ''),
                nouveau_transporteur: saisie.nouveau_transporteur ?? {},
                devise: texte(saisie.devise).toUpperCase(),
                zones: saisie.zones.map(zone => ({ ...zone, cle: identifiant() })),
                jours,
                prix_trajets_extra: { ...saisie.prix_trajets_extra },
            };

            this.actualiserJours(prestation);
            return prestation;
        },

        actualiserJours(prestation) {
            if (this.estEdition) return;

            const prixParDate = new Map(prestation.jours.map(jour => [jour.date, jour.prix]));

            prestation.jours = (this.groupe?.joursProgramme ?? []).map(({ date, titre, trajet, trajets_extra = [] }, index) => ({
                date,
                titre: texte(titre),
                trajet,
                trajets_extra,
                numero: index + 1,
                prix: prixParDate.get(date) ?? '',
            }));
        },

        joursDansLaPeriode(prestation) {
            return prestation.jours.filter(jour => jour.date >= prestation.date_debut && jour.date <= prestation.date_fin);
        },

        libelleJour(date) {
            const instant = dateMillis(date);
            return Number.isFinite(instant) ? formatJour.format(instant) : '';
        },

        libelleZone(prestation) {
            const [depart] = prestation.zones;
            return texte(depart?.ville) || texte(depart?.pays);
        },

        prixDeBaseSaisis(prestation) {
            const prix = prestation.mode_tarification_prevu === 'journalier'
                ? this.joursDansLaPeriode(prestation).map(jour => jour.prix)
                : [prestation.prix_forfait];

            return prix.map(montantEnUnites).filter(montant => montant !== null);
        },

        totalPrestation(prestation) {
            const saisis = this.prixDeBaseSaisis(prestation);
            if (saisis.length === 0) return 'En attente';

            const devise = texte(prestation.devise).toUpperCase();
            const provisoire = prestation.mode_tarification_prevu === 'journalier'
                && saisis.length < this.joursDansLaPeriode(prestation).length;
            return [formatTotal(saisis), devise, provisoire ? '· Provisoire' : ''].filter(Boolean).join(' ');
        },

        joursASauvegarder(prestation) {
            return this.joursDansLaPeriode(prestation).map(({ date, prix }) => ({ date, prix }));
        },

        prixTrajetsExtraASauvegarder(prestation) {
            const trajetsDansLaPeriode = new Set(this.joursDansLaPeriode(prestation)
                .flatMap(jour => Object.keys(jour.trajets_extra)));

            return Object.fromEntries(Object.entries(prestation.prix_trajets_extra)
                .filter(([id, prix]) => trajetsDansLaPeriode.has(id) && prix !== null && prix !== ''));
        },

        paysVide(nom = '') {
            return { cle: identifiant(), nom, mode: '', prestations: [] };
        },

        changerPortee(portee) {
            this.portee = portee;
            this.redimensionner(this.paysMultiples, portee === 'un' ? 1 : Math.max(2, this.paysMultiples.length), () => this.paysVide(this.paysInitial));
        },

        changerModePays(pays, mode) {
            pays.mode = mode;
            this.redimensionner(pays.prestations, mode === 'unique' ? 1 : Math.max(2, pays.prestations.length), () => this.prestationVide());
        },

        ajusterPays(nombre) {
            this.redimensionner(this.paysMultiples, Math.min(20, Math.max(2, Number(nombre) || 2)), () => this.paysVide());
        },

        ajusterPrestations(pays, nombre) {
            this.redimensionner(pays.prestations, Math.min(20, Math.max(2, Number(nombre) || 2)), () => this.prestationVide());
        },

        redimensionner(elements, nombre, creer) {
            if (elements.length > nombre) elements.splice(nombre);
            while (elements.length < nombre) elements.push(creer());
        },

        ajouterZone(prestation) {
            prestation.zones.push({ pays: prestation.zones.at(-1)?.pays ?? '', ville: '', cle: identifiant() });
        },

        donnees() {
            const format = (prestation, zones) => {
                const { cle, jours, nombre_jours, prix_trajets_extra, ...champs } = prestation;
                const { nom, whatsapp } = prestation.nouveau_transporteur;
                const nouveauTransporteur = this.estEdition ? prestation.nouveau_transporteur : { nom, whatsapp };
                return {
                    ...champs,
                    zones: zones.map(({ pays, ville }) => ({ pays, ville })),
                    transporteur_id: prestation.transporteur_id === 'nouveau' ? null : prestation.transporteur_id,
                    nouveau_transporteur: prestation.transporteur_id === 'nouveau' ? nouveauTransporteur : null,
                    prix_forfait: prestation.mode_tarification_prevu === 'forfait' ? prestation.prix_forfait : null,
                    jours: !this.estEdition && prestation.mode_tarification_prevu === 'journalier' ? this.joursASauvegarder(prestation) : [],
                    prix_trajets_extra: this.estEdition ? undefined : this.prixTrajetsExtraASauvegarder(prestation),
                };
            };

            return serialiser(this.organisation === 'unique'
                ? [format(this.prestationUnique, this.prestationUnique.zones)]
                : this.paysMultiples.flatMap(pays => pays.prestations.map(prestation =>
                    format(prestation, prestation.zones.map(zone => ({ pays: pays.nom, ville: zone.ville }))))));
        },
    }));

    Alpine.data('transportCircuit', (configuration) => ({
        ...configuration,

        init() {
            this.jours = this.jours.map(jour => ({
                ...jour,
                cle: identifiant(),
                etapes: (jour.etapes ?? []).map(etape => ({ ...etape, cle: identifiant() })),
            }));
            if (this.jours.length === 0) this.ajouterJour();
        },

        ajouterJour() {
            this.jours.push({ cle: identifiant(), date: this.jours.at(-1)?.date ?? this.dateDebut, etapes: [] });
        },

        ajouterEtape(jour) {
            jour.etapes.push({ cle: identifiant(), nom_lieu: '', description: '', horaire: '' });
        },

        deplacer(elements, index, decalage) {
            const [element] = elements.splice(index, 1);
            elements.splice(index + decalage, 0, element);
        },

        donnees() {
            return serialiser(this.jours.map(({ cle, extra_seulement, etapes, ...jour }) => ({
                ...jour,
                etapes: etapes.map(({ cle, ...etape }) => etape),
            })));
        },

        total() {
            const prix = this.mode === 'forfait' ? [this.prixForfait] : this.jours.filter(jour => !jour.extra_seulement).map(jour => jour.prix);
            const saisis = prix.map(montantEnUnites).filter(montant => montant !== null);
            return saisis.length ? formatTotal(saisis) + ' ' + this.devise : 'En attente de devis';
        },
    }));
});

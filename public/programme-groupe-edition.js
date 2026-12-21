(() => {
    const selection = document.querySelector('[data-programme-edition-selection]');

    if (selection) {
        selection.elements.voyage_id.addEventListener('change', () => {
            selection.elements.groupe_id.disabled = true;
            selection.requestSubmit();
        });
        selection.elements.groupe_id.addEventListener('change', () => selection.requestSubmit());
    }

    const formulaire = document.querySelector('[data-programme-edition-form]');
    if (!formulaire) return;

    const jours = formulaire.querySelector('[data-programme-edition-jours]');
    const modele = jours.querySelector('[data-programme-edition-modele]');
    const modeleTrajetExtra = formulaire.querySelector('[data-programme-edition-extra-modele]');
    const dateDebut = formulaire.elements.programme_date_debut;
    const dateFin = formulaire.elements.programme_date_fin;
    const duree = formulaire.querySelector('[data-programme-edition-duree]');
    const messageDates = formulaire.querySelector('#programme-edition-dates-message');
    const donnees = JSON.parse(formulaire.querySelector('[data-programme-edition-donnees]').textContent);
    const formaterDate = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeZone: 'UTC' });
    const maximumJours = Number(formulaire.dataset.maximumJours);
    const jourEnMillisecondes = 86400000;
    const brouillons = new Map([...jours.querySelectorAll('[data-programme-edition-jour]')]
        .map(ligne => [ligne.dataset.programmeEditionJour, ligne]));

    function ajouterTrajetExtra(jour, trajetExtra = {}) {
        const ligne = modeleTrajetExtra.content.firstElementChild.cloneNode(true);
        const trajet = ligne.querySelector('[data-programme-edition-extra-trajet]');
        trajet.value = typeof trajetExtra.trajet === 'string' ? trajetExtra.trajet : '';
        ligne.querySelector('[data-programme-edition-extra-statut]').value = [true, 1, '1'].includes(trajetExtra.inclus) ? '1' : '0';
        jour.querySelector('[data-programme-edition-extras]').append(ligne);

        return trajet;
    }

    function synchroniserTrajetsExtra(jour) {
        const trajets = [...jour.querySelectorAll('[data-programme-edition-extra]')]
            .map(extra => ({
                trajet: extra.querySelector('[data-programme-edition-extra-trajet]').value.trim(),
                inclus: extra.querySelector('[data-programme-edition-extra-statut]').value === '1',
            }))
            .filter(extra => extra.trajet !== '');

        jour.querySelector('[data-programme-edition-extras-valeurs]').value = JSON.stringify(trajets);
    }

    function initialiserTrajetsExtra(jour, valeurs) {
        if (typeof valeurs === 'string') {
            try {
                valeurs = JSON.parse(valeurs);
            } catch {
                valeurs = [];
            }
        }

        if (Array.isArray(valeurs)) {
            for (const extra of valeurs) {
                if (extra && typeof extra === 'object') ajouterTrajetExtra(jour, extra);
            }
        }

        synchroniserTrajetsExtra(jour);
    }

    function preparerJour(date, iso) {
        const ligne = modele.content.firstElementChild.cloneNode(true);
        const affichageDate = ligne.querySelector('[data-programme-edition-date]');
        ligne.dataset.programmeEditionJour = iso;
        affichageDate.dateTime = iso;
        affichageDate.textContent = formaterDate.format(date);

        for (const champ of ligne.querySelectorAll('[data-programme-edition-champ]')) {
            const nom = champ.dataset.programmeEditionChamp;
            const valeur = donnees[iso]?.[nom];
            champ.id = `programme-jour-${iso}-${nom}`;
            champ.name = `programme_jours[${iso}][${nom}]`;
            champ.value = typeof valeur === 'string' ? valeur : '';
            ligne.querySelector(`[data-programme-edition-libelle="${nom}"]`).htmlFor = champ.id;
        }

        ligne.querySelector('[data-programme-edition-extras-valeurs]').name = `programme_jours[${iso}][trajets_extra]`;
        initialiserTrajetsExtra(ligne, donnees[iso]?.trajets_extra);
        brouillons.set(iso, ligne);
        return ligne;
    }

    function actualiserJours() {
        const debut = dateDebut.valueAsNumber;
        const fin = dateFin.valueAsNumber;
        let erreur = '';
        let nombreJours = 0;
        dateFin.setCustomValidity('');

        if (dateDebut.validity.valid && dateFin.validity.valid) {
            if (fin < debut) {
                erreur = 'La date de fin doit être égale ou postérieure à la date de début.';
            } else if ((fin - debut) / jourEnMillisecondes + 1 > maximumJours) {
                erreur = `Le programme peut couvrir jusqu’à ${maximumJours} jours.`;
            } else {
                nombreJours = (fin - debut) / jourEnMillisecondes + 1;
            }
        }

        dateFin.setCustomValidity(erreur);
        duree.textContent = `${nombreJours} ${nombreJours < 2 ? 'jour' : 'jours'}`;
        messageDates.textContent = erreur || 'Choisissez un début et une fin dans les dates du groupe.';
        messageDates.hidden = nombreJours > 0;

        const lignes = [];
        for (let index = 0; index < nombreJours; index += 1) {
            const date = new Date(debut + index * jourEnMillisecondes);
            const iso = date.toISOString().slice(0, 10);
            const ligne = brouillons.get(iso) ?? preparerJour(date, iso);
            ligne.querySelector('[data-programme-edition-numero]').textContent = `Jour ${index + 1}`;
            lignes.push(ligne);
        }

        if (lignes.length > 0 && !lignes.some(ligne => ligne.open)) {
            lignes[0].open = true;
        }

        jours.replaceChildren(...lignes, modele);
    }

    jours.addEventListener('click', event => {
        const ajouter = event.target.closest('[data-programme-edition-extra-ajouter]');
        const retirer = event.target.closest('[data-programme-edition-extra-retirer]');

        if (ajouter) {
            const jour = ajouter.closest('[data-programme-edition-jour]');
            ajouterTrajetExtra(jour).focus();
            synchroniserTrajetsExtra(jour);
        } else if (retirer) {
            const jour = retirer.closest('[data-programme-edition-jour]');
            retirer.closest('[data-programme-edition-extra]').remove();
            synchroniserTrajetsExtra(jour);
            jour.querySelector('[data-programme-edition-extra-ajouter]').focus();
        }
    });

    function actualiserTrajetsExtra(event) {
        const extra = event.target.closest('[data-programme-edition-extra]');
        if (extra) synchroniserTrajetsExtra(extra.closest('[data-programme-edition-jour]'));
    }

    jours.addEventListener('input', actualiserTrajetsExtra);
    jours.addEventListener('change', actualiserTrajetsExtra);
    dateDebut.addEventListener('input', actualiserJours);
    dateFin.addEventListener('input', actualiserJours);

    for (const [iso, jour] of brouillons) {
        initialiserTrajetsExtra(jour, donnees[iso]?.trajets_extra);
    }

    actualiserJours();
})();

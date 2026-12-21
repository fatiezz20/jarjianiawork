<script @if (request()->attributes->has('transportNonce')) nonce="{{ request()->attributes->get('transportNonce') }}" @endif>
    (() => {
        const formulaire = document.querySelector('[data-devis-transport]');
        const sortie = formulaire.querySelector('[data-total-transport]');
        const selecteurMode = formulaire.querySelector('[data-mode-tarification]');
        const formatNombre = new Intl.NumberFormat('fr-FR');

        function formaterMontant(montant) {
            const decimales = String(montant % 10000n).padStart(4, '0').replace(/0+$/, '').padEnd(2, '0');
            return formatNombre.format(montant / 10000n) + ',' + decimales;
        }

        function actualiserTotal() {
            const totaux = new Map();

            for (const champ of formulaire.querySelectorAll('[data-prix-devise]')) {
                const code = champ.dataset.prixDevise === 'extra'
                    ? champ.closest('.transport-extra').querySelector('[data-devise-extra]').value
                    : champ.dataset.prixDevise;
                if (champ.disabled || !champ.validity.valid || !/^[A-Z]{3}$/.test(code) || !/^\d{1,10}(\.\d{1,4})?$/.test(champ.value)) continue;

                const [entier, decimales = ''] = champ.value.split('.');
                const montant = BigInt(entier) * 10000n + BigInt(decimales.padEnd(4, '0'));
                totaux.set(code, (totaux.get(code) ?? 0n) + montant);
            }

            sortie.textContent = totaux.size
                ? 'Total saisi · ' + [...totaux].sort().map(([code, total]) => formaterMontant(total) + ' ' + code).join(' · ')
                : 'En attente de devis';
        }

        function actualiserMode() {
            for (const bloc of formulaire.querySelectorAll('[data-prix-mode]')) {
                const inactif = bloc.dataset.prixMode !== selecteurMode.value;
                bloc.hidden = inactif;
                bloc.querySelector('input').disabled = inactif;
            }

            actualiserTotal();
        }

        formulaire.addEventListener('input', actualiserTotal);
        selecteurMode?.addEventListener('change', actualiserMode);
        actualiserTotal();
    })();
</script>

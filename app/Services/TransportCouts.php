<?php

namespace App\Services;

use App\Models\Transport;
use App\Models\TransportDevis;
use Illuminate\Support\Collection;

class TransportCouts
{
    public const NON_VENTILE = 'non-ventile';

    /** @return array{devis_initial: ?TransportDevis, initial: array<string, int>, extras: array<string, int>, tips: array<string, int>, total: array<string, int>, provisoire: bool} */
    public function prestation(Transport $transport): array
    {
        $devis = $transport->devis->where('type_devis', 'initial')
            ->reject(fn (TransportDevis $version): bool => $version->statut === 'brouillon' && $version->transport_lien_partage_id !== null);
        $accepte = $devis->firstWhere('statut', 'accepte');
        $courant = $accepte ?? $devis->first(fn (TransportDevis $version): bool => in_array($version->statut, ['brouillon', 'soumis'], true));
        $initial = [];
        $extras = [];
        $tips = [];

        if ($courant !== null && ($montant = $this->montantDevis($courant)) !== null) {
            $initial[$courant->devise] = $montant;
        }

        foreach ($transport->extras as $extra) {
            $prix = $extra->propositions->firstWhere('statut', 'accepte');

            if ($prix !== null) {
                $this->additionner($extras, [$prix->devise => self::unites($prix->prix_propose)]);
            }
        }

        foreach ($transport->tips as $tip) {
            $this->additionner($tips, [$tip->devise => self::unites($tip->montant)]);
        }

        $total = $initial;
        $this->additionner($total, $extras);
        $this->additionner($total, $tips);

        return [
            'devis_initial' => $courant,
            'initial' => $initial,
            'extras' => $extras,
            'tips' => $tips,
            'total' => $total,
            'provisoire' => $accepte === null
                || $devis->contains(fn (TransportDevis $version): bool => $version->version > $accepte->version && in_array($version->statut, ['brouillon', 'soumis'], true))
                || $transport->extras->contains(fn ($extra): bool => in_array($extra->statut, ['en_attente', 'propose'], true)),
        ];
    }

    /** @param Collection<int, Transport> $transports
     * @return array<string, array{pays: string, total: array<string, int>, provisoire: bool, non_ventile: bool, transports: list<Transport>}>
     */
    public function parPays(Collection $transports): array
    {
        $lignes = [];

        foreach ($transports as $transport) {
            $pays = $transport->paysCouverts();

            foreach ($pays as $nom) {
                $cle = self::clePays($nom);
                $lignes[$cle] ??= $this->ligne($nom);
                $lignes[$cle]['transports'][] = $transport;
            }

            $cle = $pays->count() > 1 ? self::NON_VENTILE : self::clePays((string) $pays->first());

            if ($pays->isEmpty()) {
                continue;
            }

            $lignes[$cle] ??= $this->ligne('Transport multination / Montant non ventilé');

            if ($cle === self::NON_VENTILE) {
                $lignes[$cle]['transports'][] = $transport;

                foreach ($pays as $nom) {
                    $lignes[self::clePays($nom)]['non_ventile'] = true;
                }
            }

            $cout = $this->prestation($transport);
            $this->additionner($lignes[$cle]['total'], $cout['total']);
            $lignes[$cle]['provisoire'] = $lignes[$cle]['provisoire'] || $cout['provisoire'];
        }

        uasort($lignes, fn (array $a, array $b): int => strnatcasecmp($a['pays'], $b['pays']));

        return $lignes;
    }

    public function montantDevis(TransportDevis $devis): ?int
    {
        if ($devis->type_devis !== 'initial') {
            return null;
        }

        if ($devis->mode_tarification === 'forfait') {
            return $devis->prix_forfait === null ? null : self::unites($devis->prix_forfait);
        }

        $prix = $devis->jours->pluck('prix')->filter(fn (?string $montant): bool => $montant !== null);

        return $prix->isEmpty() ? null : $prix->sum(fn (string $montant): int => self::unites($montant));
    }

    /** @return array<string, int> */
    public function montantsDuDevisParDevise(TransportDevis $devis): array
    {
        if ($devis->type_devis === 'initial') {
            $montant = $this->montantDevis($devis);

            return $montant === null ? [] : [$devis->devise => $montant];
        }

        $montants = [];
        foreach ($devis->extras as $proposition) {
            $this->additionner($montants, [$proposition->devise => self::unites($proposition->prix_propose)]);
        }

        return $montants;
    }

    public static function clePays(string $pays): string
    {
        return hash('sha256', mb_strtolower($pays));
    }

    public static function unites(string $montant): int
    {
        [$entier, $decimal] = array_pad(explode('.', $montant, 2), 2, '');

        return (int) $entier * 10000 + (int) str_pad($decimal, 4, '0');
    }

    public static function formater(int $unites): string
    {
        $decimales = rtrim(sprintf('%04d', $unites % 10000), '0');

        return number_format(intdiv($unites, 10000), 0, ',', ' ').','.str_pad($decimales, 2, '0');
    }

    /**
     * @param  array<string, int>  $cible
     * @param  array<string, int>  $montants
     */
    private function additionner(array &$cible, array $montants): void
    {
        foreach ($montants as $devise => $montant) {
            $cible[$devise] = ($cible[$devise] ?? 0) + $montant;
        }

        ksort($cible);
    }

    /** @return array{pays: string, total: array<string, int>, provisoire: bool, non_ventile: bool, transports: list<Transport>} */
    private function ligne(string $nom): array
    {
        return ['pays' => $nom, 'total' => [], 'provisoire' => false, 'non_ventile' => false, 'transports' => []];
    }
}

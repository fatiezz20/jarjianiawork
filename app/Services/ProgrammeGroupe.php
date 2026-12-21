<?php

namespace App\Services;

use App\Models\Groupe;
use App\Models\Voyage;
use Illuminate\Support\Carbon;

class ProgrammeGroupe
{
    public const MAXIMUM_JOURS = 100;

    /**
     * @return list<array{date: string, titre: ?string, trajet: ?string, trajets_extra: array<string, string>, numero: int}>
     */
    public function calendrier(Groupe $groupe, ?Voyage $voyage = null): array
    {
        $voyage ??= $groupe->voyage;
        $jours = $groupe->programme_jours ?? $voyage?->programme_jours ?? [];

        if ($jours === [] && blank($groupe->programme_titre) && $groupe->programme_date_fin === null) {
            return [];
        }

        $debut = $groupe->dateProgramme();
        $fin = $this->dateFin($groupe, $debut, $jours);
        $jours = $this->joursParDate($jours, $debut);
        $calendrier = [];

        foreach ($this->dates($debut, $fin) as $date => $_) {
            $calendrier[] = [
                'date' => $date,
                'titre' => $jours[$date]['titre'] ?? null,
                'trajet' => $jours[$date]['trajets'] ?? null,
                'trajets_extra' => $this->trajetsExtraParCle($date, array_column($jours[$date]['trajets_extra'] ?? [], 'trajet')),
                'numero' => count($calendrier) + 1,
            ];
        }

        return $calendrier;
    }

    /**
     * @param  list<string>  $trajets
     * @return array<string, string>
     */
    private function trajetsExtraParCle(string $date, array $trajets): array
    {
        $occurrences = [];
        $trajetsParCle = [];

        foreach ($trajets as $trajet) {
            $occurrence = $occurrences[$trajet] ?? 0;
            $occurrences[$trajet] = $occurrence + 1;
            $cle = hash('sha256', implode("\0", [$date, $trajet, $occurrence]));
            $trajetsParCle[$cle] = $trajet;
        }

        return $trajetsParCle;
    }

    /** @param array<array-key, array<string, mixed>> $jours */
    public function dateFin(Groupe $groupe, Carbon $debut, array $jours): Carbon
    {
        $fin = $groupe->programme_date_fin;

        if ($fin === null && $jours !== [] && array_is_list($jours)) {
            $fin = $debut->copy()->addDays(count($jours) - 1);
        }

        if ($fin === null || $fin < $debut) {
            $fin = $groupe->date_retour;
        }

        return min($fin, $groupe->date_retour, $debut->copy()->addDays(self::MAXIMUM_JOURS - 1));
    }

    /** @return array<string, array{}> */
    public function dates(Carbon $debut, Carbon $fin): array
    {
        $dates = [];

        for ($date = $debut->copy(); $date <= $fin; $date->addDay()) {
            $dates[$date->toDateString()] = [];
        }

        return $dates;
    }

    /**
     * @param  array<array-key, array<string, mixed>>  $jours
     * @return array<string, array<string, mixed>>
     */
    public function joursParDate(array $jours, Carbon $debut): array
    {
        if (! array_is_list($jours)) {
            return $jours;
        }

        $date = $debut->copy();
        $joursParDate = [];

        foreach ($jours as $jour) {
            $joursParDate[$date->toDateString()] = $jour;
            $date->addDay();
        }

        return $joursParDate;
    }
}

<?php

namespace App\Models;

use Database\Factories\IntervenantFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Intervenant extends Model
{
    /** @use HasFactory<IntervenantFactory> */
    use HasFactory, HasUuids;

    public const TYPES = [
        'guide' => 'Guide local',
        'accompagnateur' => 'Accompagnateur de Jarjinia',
    ];

    public const ORIGINES = [
        'transport' => 'Fourni par une agence de transport',
        'independant' => 'Guide indépendant',
    ];

    public const MODES = [
        'inclus' => 'Inclus dans le prix du transport',
        'journalier' => 'Par jour',
        'forfait' => 'Forfait',
    ];

    protected $fillable = [
        'groupe_id', 'transport_id', 'type', 'origine', 'nom', 'contact', 'langue', 'pays', 'ville',
        'date_debut', 'date_fin', 'mode_tarification', 'prix', 'devise', 'nombre_jours', 'tarifs_programme',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'prix' => 'decimal:2',
            'nombre_jours' => 'integer',
            'tarifs_programme' => 'array',
        ];
    }

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class);
    }

    public function transport(): BelongsTo
    {
        return $this->belongsTo(Transport::class);
    }

    /** @return array<string, array{prix: ?string, extras: array<string, ?string>}> */
    public function prixProgramme(): array
    {
        $prix = [];

        foreach ($this->tarifs_programme ?? [] as $jour) {
            $prix[$jour['date']] = [
                'prix' => $jour['prix'],
                'extras' => array_map(fn (array $extra): ?string => $extra['prix'], $jour['trajets_extra']),
            ];
        }

        return $prix;
    }

    public function totalAffiche(): string
    {
        if ($this->mode_tarification === 'inclus') {
            return 'Inclus dans le transport';
        }

        if ($this->mode_tarification === 'journalier' && $this->tarifs_programme !== null) {
            $prixAttendus = [];

            foreach ($this->prixProgramme() as $jour) {
                $prixAttendus[] = $jour['prix'];
                array_push($prixAttendus, ...array_values($jour['extras']));
            }

            $prixRenseignes = array_filter($prixAttendus, filled(...));

            if ($prixRenseignes === []) {
                return 'En attente';
            }

            $total = array_sum(array_map(self::centimes(...), $prixRenseignes));

            return $this->formaterTotal($total).(count($prixRenseignes) < count($prixAttendus) ? ' · Provisoire' : '');
        }

        if ($this->prix === null) {
            return 'En attente';
        }

        $centimes = self::centimes($this->prix);
        $total = $this->mode_tarification === 'journalier' ? $centimes * $this->nombre_jours : $centimes;

        return $this->formaterTotal($total);
    }

    private static function centimes(string $montant): int
    {
        [$entier, $decimales] = explode('.', $montant, 2) + [1 => ''];

        return (int) $entier * 100 + (int) str_pad($decimales, 2, '0');
    }

    private function formaterTotal(int $total): string
    {
        return number_format(intdiv($total, 100), 0, ',', ' ').','.sprintf('%02d', $total % 100).' '.$this->devise;
    }
}

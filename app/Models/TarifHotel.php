<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TarifHotel extends Model
{
    use HasFactory, HasUuids;

    public const SAISONS = [
        'haute' => 'Haute saison',
        'basse' => 'Basse saison',
        'moyenne' => 'Moyenne saison',
        'speciale' => 'Saison spéciale',
    ];

    public const CHAMBRES = [
        'prix_nuit_triple' => ['label' => 'Triple', 'occupation' => 3],
        'prix_nuit_double' => ['label' => 'Double', 'occupation' => 2],
        'prix_nuit_single' => ['label' => 'Single', 'occupation' => 1],
    ];

    public const TARIFS_ENFANTS = [
        'prix_enfant_0_6' => '0–6 ans',
        'prix_enfant_6_11' => '6–11 ans',
        'prix_enfant_11_plus' => '11 ans et plus',
    ];

    protected $table = 'tarifs_hotels';

    protected $fillable = [
        'voyage_hotel_id', 'saison', 'date_debut', 'date_fin',
        'prix_nuit_triple', 'prix_nuit_double', 'prix_nuit_single',
        'prix_enfant_0_6', 'prix_enfant_6_11', 'prix_enfant_11_plus',
        'taxe', 'unite_taxe', 'devise', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            ...array_fill_keys([...array_keys(self::CHAMBRES), ...array_keys(self::TARIFS_ENFANTS), 'taxe'], 'decimal:2'),
        ];
    }

    public function voyageHotel(): BelongsTo
    {
        return $this->belongsTo(VoyageHotel::class);
    }

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->whereHas('voyageHotel', fn (Builder $sejour): Builder => $sejour
            ->whereHas('voyage')
            ->whereHas('hotel'));
    }

    /** @return array<string, string> */
    public function prixSejourParPersonne(): array
    {
        $prixSejour = [];

        foreach (self::CHAMBRES as $champ => $chambre) {
            [$unites, $centimes] = explode('.', $this->getAttribute($champ));
            $totalCentimes = ((int) $unites * 100 + (int) $centimes) * $this->voyageHotel->nombre_nuits;
            $occupation = $chambre['occupation'];
            $montant = intdiv($totalCentimes + intdiv($occupation, 2), $occupation);

            $prixSejour[$champ] = sprintf('%d.%02d', intdiv($montant, 100), $montant % 100);
        }

        return $prixSejour;
    }
}

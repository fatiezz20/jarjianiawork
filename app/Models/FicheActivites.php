<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['groupe_id', 'pays', 'categorie', 'nombre_personnes', 'devise'])]
class FicheActivites extends Model
{
    use HasFactory, HasUuids;

    public const CATEGORIES = [
        'visite' => 'Visite',
        'excursion' => 'Excursion',
        'soiree' => 'Party / Soirée',
        'spectacle' => 'Spectacle',
        'loisirs' => 'Loisirs',
        'autre' => 'Autre',
    ];

    public const DEVISES = [
        'MAD', 'EUR', 'USD', 'AED', 'AUD', 'AZN', 'CAD', 'CHF', 'CNY', 'EGP', 'GBP', 'IDR', 'INR',
        'JOD', 'JPY', 'KWD', 'MYR', 'OMR', 'QAR', 'SAR', 'SGD', 'THB', 'TND', 'TRY', 'VND', 'XOF',
    ];

    public const MAX_PERSONNES = 65535;

    public const MAX_ENTREES = 100;

    protected $table = 'fiches_activites';

    protected function casts(): array
    {
        return ['nombre_personnes' => 'integer'];
    }

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class);
    }

    public function entrees(): HasMany
    {
        return $this->hasMany(EntreeActivite::class)->orderBy('ordre');
    }

    /** @return array{initial: ?int, final: ?int} */
    public function totaux(): array
    {
        $totaux = ['initial' => null, 'final' => null];

        foreach (['initial', 'final'] as $type) {
            $montants = $this->entrees->map(fn (EntreeActivite $entree): ?int => EntreeActivite::total($entree->{'prix_'.$type}, $this->nombre_personnes));

            if ($montants->isNotEmpty() && ! $montants->containsStrict(null)) {
                $totaux[$type] = $montants->sum();
            }
        }

        return $totaux;
    }

    public function formatMontant(?int $centimes, string $valeurManquante = '—'): string
    {
        if ($centimes === null) {
            return $valeurManquante;
        }

        return number_format(intdiv($centimes, 100), 0, ',', ' ').','.str_pad((string) ($centimes % 100), 2, '0', STR_PAD_LEFT).' '.$this->devise;
    }
}

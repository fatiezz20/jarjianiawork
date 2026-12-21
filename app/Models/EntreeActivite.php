<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ordre', 'nom', 'prix_initial', 'prix_final'])]
class EntreeActivite extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'entrees_activites';

    protected function casts(): array
    {
        return ['prix_initial' => 'decimal:2', 'prix_final' => 'decimal:2'];
    }

    public function ficheActivites(): BelongsTo
    {
        return $this->belongsTo(FicheActivites::class);
    }

    public static function total(?string $prix, int $nombrePersonnes = 1): ?int
    {
        return $prix === null ? null : (int) str_replace('.', '', $prix) * $nombrePersonnes;
    }
}

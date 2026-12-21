<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Fillable([
    'voyage_id', 'nom', 'reference', 'date_depart', 'date_retour', 'capacite', 'statut', 'notes',
    'programme_date_debut', 'programme_date_fin', 'programme_titre', 'programme_jours',
])]
class Groupe extends Model
{
    use HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'date_depart' => 'date',
            'date_retour' => 'date',
            'programme_date_debut' => 'date',
            'programme_date_fin' => 'date',
            'programme_jours' => 'array',
            'capacite' => 'integer',
        ];
    }

    public function dateProgramme(): Carbon
    {
        $date = $this->programme_date_debut;

        return $date !== null && $date >= $this->date_depart && $date <= $this->date_retour
            ? $date
            : $this->date_depart;
    }

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }

    public function groupeAgences(): HasMany
    {
        return $this->hasMany(GroupeAgence::class);
    }

    public function transports(): HasMany
    {
        return $this->hasMany(Transport::class);
    }
}

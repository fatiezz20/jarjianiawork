<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nom', 'destination', 'destination_id', 'duree_jours', 'programme_pdf_path', 'programme_jours', 'programme_inclus', 'programme_non_inclus', 'statut'])]
class Voyage extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'nom',
        'destination',
        'destination_id',
        'duree_jours',
        'programme_pdf_path',
        'programme_jours',
        'programme_inclus',
        'programme_non_inclus',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'duree_jours' => 'integer',
            'programme_jours' => 'array',
        ];
    }

    public function destinationRelation(): BelongsTo
    {
        return $this->belongsTo(Destination::class, 'destination_id');
    }

    public function agences(): BelongsToMany
    {
        return $this->belongsToMany(Agence::class, 'voyage_agences', 'voyage_id', 'agence_id')
            ->using(VoyageAgence::class)
            ->withPivot('id')
            ->withTimestamps();
    }

    public function hotels(): BelongsToMany
    {
        return $this->belongsToMany(Hotel::class, 'voyage_hotels')
            ->using(VoyageHotel::class)
            ->withPivot('id', 'nombre_nuits')
            ->withTimestamps();
    }

    public function voyageHotels(): HasMany
    {
        return $this->hasMany(VoyageHotel::class);
    }

    public function groupes(): HasMany
    {
        return $this->hasMany(Groupe::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nom', 'responsable', 'email', 'telephone', 'whatsapp', 'ville', 'pays', 'adresse', 'notes', 'statut'])]
class Agence extends Model
{
    protected $fillable = [
        'nom',
        'responsable',
        'email',
        'telephone',
        'ville',
        'pays',
        'adresse',
        'notes',
        'statut',
    ];

    use HasUuids, SoftDeletes;

    public function voyages(): BelongsToMany
    {
        return $this->belongsToMany(Voyage::class, 'voyage_agences', 'agence_id', 'voyage_id')
            ->using(VoyageAgence::class)
            ->withPivot('id')
            ->withTimestamps();
    }
}

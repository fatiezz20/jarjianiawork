<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DossierClient extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $table = 'dossiers_clients';

    protected $fillable = [
        'groupe_agence_id',
        'reference',
        'nom_dossier',
        'type_dossier',
        'statut',
    ];

    public function groupeAgence(): BelongsTo
    {
        return $this->belongsTo(GroupeAgence::class);
    }

    public function passagers(): HasMany
    {
        return $this->hasMany(Passager::class);
    }
}

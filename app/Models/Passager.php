<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Passager extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'dossier_client_id',
        'nom',
        'prenom',
    ];

    public function dossierClient(): BelongsTo
    {
        return $this->belongsTo(DossierClient::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DocumentPassager::class);
    }
}

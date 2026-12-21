<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['groupe_id', 'voyage_agence_id'])]
class GroupeAgence extends Model
{
    use HasUuids;

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class);
    }

    public function voyageAgence(): BelongsTo
    {
        return $this->belongsTo(VoyageAgence::class);
    }

    public function dossiersClients(): HasMany
    {
        return $this->hasMany(DossierClient::class);
    }
}

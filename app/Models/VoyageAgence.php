<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

class VoyageAgence extends Pivot
{
    use HasUuids;

    protected $table = 'voyage_agences';

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }

    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    public function groupeAgences(): HasMany
    {
        return $this->hasMany(GroupeAgence::class);
    }
}

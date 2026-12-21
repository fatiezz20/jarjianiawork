<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Destination extends Model
{
    use HasUuids;

    protected $fillable = ['nom', 'slug'];

    public function voyages(): HasMany
    {
        return $this->hasMany(Voyage::class);
    }
}

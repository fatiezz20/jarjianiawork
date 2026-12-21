<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Hotel extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = ['nom', 'ville', 'pays', 'etoiles', 'google_maps_url', 'notes'];

    protected function casts(): array
    {
        return ['etoiles' => 'integer'];
    }

    public function voyages(): BelongsToMany
    {
        return $this->belongsToMany(Voyage::class, 'voyage_hotels')
            ->using(VoyageHotel::class)
            ->withPivot('id', 'nombre_nuits')
            ->withTimestamps();
    }

    public function voyageHotels(): HasMany
    {
        return $this->hasMany(VoyageHotel::class);
    }
}

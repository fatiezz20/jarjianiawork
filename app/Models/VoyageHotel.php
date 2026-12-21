<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

class VoyageHotel extends Pivot
{
    use HasFactory, HasUuids;

    protected $table = 'voyage_hotels';

    protected $fillable = ['voyage_id', 'hotel_id', 'nombre_nuits'];

    protected function casts(): array
    {
        return ['nombre_nuits' => 'integer'];
    }

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function tarifs(): HasMany
    {
        return $this->hasMany(TarifHotel::class, 'voyage_hotel_id');
    }
}

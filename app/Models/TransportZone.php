<?php

namespace App\Models;

use Database\Factories\TransportZoneFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportZone extends Model
{
    /** @use HasFactory<TransportZoneFactory> */
    use HasFactory, HasUuids;

    protected $table = 'transport_zones';

    protected $fillable = [
        'transport_id', 'pays', 'ville', 'ordre',
    ];

    public function transport(): BelongsTo
    {
        return $this->belongsTo(Transport::class);
    }
}

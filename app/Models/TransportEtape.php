<?php

namespace App\Models;

use Database\Factories\TransportEtapeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportEtape extends Model
{
    /** @use HasFactory<TransportEtapeFactory> */
    use HasFactory, HasUuids;

    protected $table = 'transport_etapes';

    protected $fillable = [
        'transport_jour_id', 'nom_lieu', 'description', 'horaire', 'ordre',
    ];

    public function jour(): BelongsTo
    {
        return $this->belongsTo(TransportJour::class, 'transport_jour_id');
    }
}

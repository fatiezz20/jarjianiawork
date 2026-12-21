<?php

namespace App\Models;

use Database\Factories\TransportJourFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransportJour extends Model
{
    /** @use HasFactory<TransportJourFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'transport_jours';

    protected $fillable = [
        'transport_id', 'numero_jour', 'date', 'titre', 'notes',
        'ordre', 'extra_seulement',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'numero_jour' => 'integer',
            'ordre' => 'integer',
            'extra_seulement' => 'boolean',
        ];
    }

    public function transport(): BelongsTo
    {
        return $this->belongsTo(Transport::class);
    }

    public function etapes(): HasMany
    {
        return $this->hasMany(TransportEtape::class)->orderBy('ordre');
    }

    public function extras(): HasMany
    {
        return $this->hasMany(TransportExtra::class);
    }
}

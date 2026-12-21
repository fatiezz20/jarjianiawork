<?php

namespace App\Models;

use Database\Factories\TransportExtraFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportExtra extends Model
{
    /** @use HasFactory<TransportExtraFactory> */
    use HasFactory, HasUuids;

    protected $table = 'transport_extras';

    protected $fillable = [
        'transport_id', 'transport_jour_id', 'date', 'description', 'itineraire',
        'notes', 'statut',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function transport(): BelongsTo
    {
        return $this->belongsTo(Transport::class);
    }

    public function jour(): BelongsTo
    {
        return $this->belongsTo(TransportJour::class, 'transport_jour_id')->withTrashed();
    }

    public function propositions(): HasMany
    {
        return $this->hasMany(TransportDevisExtra::class, 'transport_extra_id');
    }

    public const STATUTS = ['en_attente' => 'En attente de prix', 'propose' => 'Prix proposé', 'accepte' => 'Accepté', 'refuse' => 'Refusé'];
}

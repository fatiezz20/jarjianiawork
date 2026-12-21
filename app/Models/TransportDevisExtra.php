<?php

namespace App\Models;

use Database\Factories\TransportDevisExtraFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportDevisExtra extends Model
{
    /** @use HasFactory<TransportDevisExtraFactory> */
    use HasFactory, HasUuids;

    protected $table = 'transport_devis_extras';

    protected $fillable = [
        'transport_devis_id', 'transport_extra_id', 'prix_propose', 'devise', 'statut',
    ];

    protected function casts(): array
    {
        return [
            'prix_propose' => 'decimal:4',
        ];
    }

    public function devis(): BelongsTo
    {
        return $this->belongsTo(TransportDevis::class, 'transport_devis_id');
    }

    public function extra(): BelongsTo
    {
        return $this->belongsTo(TransportExtra::class, 'transport_extra_id');
    }
}

<?php

namespace App\Models;

use Database\Factories\TransportTipFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportTip extends Model
{
    /** @use HasFactory<TransportTipFactory> */
    use HasFactory, HasUuids;

    protected $table = 'transport_tips';

    protected $fillable = [
        'transport_id', 'nom_chauffeur', 'montant', 'devise', 'date_versement',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:4',
            'date_versement' => 'date',
        ];
    }

    public function transport(): BelongsTo
    {
        return $this->belongsTo(Transport::class);
    }
}

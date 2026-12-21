<?php

namespace App\Models;

use Database\Factories\TransportDevisJourFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportDevisJour extends Model
{
    /** @use HasFactory<TransportDevisJourFactory> */
    use HasFactory, HasUuids;

    protected $table = 'transport_devis_jours';

    protected $fillable = [
        'transport_devis_id', 'transport_jour_id', 'prix', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'prix' => 'decimal:4',
        ];
    }

    public function devis(): BelongsTo
    {
        return $this->belongsTo(TransportDevis::class, 'transport_devis_id');
    }

    public function jour(): BelongsTo
    {
        return $this->belongsTo(TransportJour::class, 'transport_jour_id')->withTrashed();
    }
}

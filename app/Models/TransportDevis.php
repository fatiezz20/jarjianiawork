<?php

namespace App\Models;

use Database\Factories\TransportDevisFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportDevis extends Model
{
    /** @use HasFactory<TransportDevisFactory> */
    use HasFactory, HasUuids;

    protected $table = 'transport_devis';

    protected $fillable = [
        'transport_id', 'transport_lien_partage_id', 'type_devis', 'mode_tarification', 'devise', 'prix_forfait',
        'version', 'revision', 'statut', 'notes_generales', 'circuit_snapshot', 'infos_prestataire',
        'soumis_le', 'accepte_le',
    ];

    protected function casts(): array
    {
        return [
            'prix_forfait' => 'decimal:4',
            'version' => 'integer',
            'revision' => 'integer',
            'circuit_snapshot' => 'array',
            'infos_prestataire' => 'array',
            'soumis_le' => 'datetime',
            'accepte_le' => 'datetime',
        ];
    }

    public function transport(): BelongsTo
    {
        return $this->belongsTo(Transport::class);
    }

    public function jours(): HasMany
    {
        return $this->hasMany(TransportDevisJour::class, 'transport_devis_id');
    }

    public function extras(): HasMany
    {
        return $this->hasMany(TransportDevisExtra::class, 'transport_devis_id');
    }

    public const TYPES = ['initial' => 'Devis initial', 'complementaire' => 'Devis complémentaire'];

    public const STATUTS = ['brouillon' => 'Brouillon', 'soumis' => 'Soumis', 'accepte' => 'Accepté', 'refuse' => 'Refusé'];
}

<?php

namespace App\Models;

use Database\Factories\TransportFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Transport extends Model
{
    /** @use HasFactory<TransportFactory> */
    use HasFactory, HasUuids;

    protected $table = 'transports';

    protected $fillable = [
        'groupe_id', 'transporteur_id', 'mode_tarification_prevu', 'type_vehicule', 'modele_vehicule',
        'annee_vehicule', 'capacite', 'date_debut', 'date_fin', 'devise',
        'statut', 'prix_trajets_extra',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'annee_vehicule' => 'integer',
            'capacite' => 'integer',
            'prix_trajets_extra' => 'array',
        ];
    }

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class);
    }

    public function transporteur(): BelongsTo
    {
        return $this->belongsTo(Transporteur::class)->withTrashed();
    }

    public function zones(): HasMany
    {
        return $this->hasMany(TransportZone::class)->orderBy('ordre');
    }

    public function jours(): HasMany
    {
        return $this->hasMany(TransportJour::class)->orderBy('ordre');
    }

    public function devis(): HasMany
    {
        return $this->hasMany(TransportDevis::class)->orderByDesc('version');
    }

    public function extras(): HasMany
    {
        return $this->hasMany(TransportExtra::class);
    }

    public function tips(): HasMany
    {
        return $this->hasMany(TransportTip::class);
    }

    public function liens(): HasMany
    {
        return $this->hasMany(TransportLienPartage::class)->latest();
    }

    public const MODES = ['journalier' => 'Prix par jour', 'forfait' => 'Prix total / Forfait'];

    public const VEHICULES = ['bus' => 'Bus', 'minibus' => 'Minibus', 'coach' => 'Autocar / Coach', 'van' => 'Van', 'voiture' => 'Voiture'];

    /** @return Collection<int, string> */
    public function paysCouverts(): Collection
    {
        return $this->zones->pluck('pays')->unique(fn (string $pays): string => mb_strtolower($pays))->values();
    }

    public function disponible(): bool
    {
        return $this->groupe?->voyage !== null;
    }
}

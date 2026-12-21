<?php

namespace App\Models;

use Database\Factories\TransporteurFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transporteur extends Model
{
    /** @use HasFactory<TransporteurFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'transporteurs';

    protected $fillable = [
        'nom', 'nom_normalise', 'telephone', 'whatsapp', 'email',
        'contact_nom',
    ];

    public function transports(): HasMany
    {
        return $this->hasMany(Transport::class);
    }
}

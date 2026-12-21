<?php

namespace App\Models;

use Database\Factories\TransportLienPartageFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportLienPartage extends Model
{
    /** @use HasFactory<TransportLienPartageFactory> */
    use HasFactory, HasUuids;

    protected $table = 'transport_liens_partage';

    protected $fillable = [
        'transport_id', 'token_hash', 'expires_at', 'revoked_at', 'last_used_at', 'saisie_tarifs',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_used_at' => 'datetime',
            'saisie_tarifs' => 'boolean',
        ];
    }

    public function transport(): BelongsTo
    {
        return $this->belongsTo(Transport::class);
    }

    protected $hidden = ['token_hash'];

    public function estActif(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }

    public static function url(string $token, ?string $type = null): string
    {
        return rtrim((string) config('services.transport.portal_url'), '/')
            .route('transport.portail.show', ['token' => $token, 'type' => $type], absolute: false);
    }
}

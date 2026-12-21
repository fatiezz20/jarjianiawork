<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentPassager extends Model
{
    use HasUuids;

    public const TYPES = [
        'passeport' => 'Passeport',
        'visa' => 'Visa',
        'photo' => 'Photo d’identité',
        'cin' => 'CIN',
        'releve_bancaire' => 'Relevé bancaire',
        'prise_en_charge' => 'Prise en charge',
    ];

    public const ADDITIONAL_TYPES = [
        'cin' => 'CIN',
        'releve_bancaire' => 'Relevé bancaire',
        'prise_en_charge' => 'Prise en charge',
    ];

    protected $table = 'documents_passagers';

    protected $fillable = [
        'passager_id',
        'type_document',
        'fichier_path',
        'mime_type',
    ];

    public function passager(): BelongsTo
    {
        return $this->belongsTo(Passager::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierPayment extends Model
{
    use HasUuids, SoftDeletes;

    public const SERVICE_TYPES = [
        'hotel' => 'Hôtel',
        'transport' => 'Transport / Bus',
        'guide' => 'Guide',
        'accompagnateur' => 'Accompagnateur',
        'restaurateur' => 'Restaurant',
        'activite' => 'Activité / Entrée',
        'autre' => 'Autre service',
    ];

    public const PAYMENT_TYPES = [
        'acompte' => 'Acompte',
        'solde' => 'Solde',
        'paiement_integral' => 'Paiement intégral',
    ];

    public const PAYMENT_STATUSES = [
        'en_attente' => 'En attente',
        'programme' => 'Programmé',
        'paye' => 'Payé',
        'retarde' => 'En retard',
        'annule' => 'Annulé',
    ];

    public const CONTRACT_STATUSES = [
        'non_signe' => 'Non signé',
        'signe_cachete' => 'Signé & cacheté',
        'en_attente_signature' => 'En attente de signature',
    ];

    protected $fillable = [
        'service_type', 'service_name', 'supplier_name', 'source_type', 'source_id',
        'voyage_id', 'groupe_id', 'group_date', 'city', 'payment_type', 'amount',
        'currency', 'due_date', 'payment_status', 'contract_status', 'signature_date',
        'paid_date',
        'invoice_path', 'contract_path', 'receipt_path', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'group_date' => 'date',
            'due_date' => 'date',
            'paid_date' => 'date',
            'signature_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class);
    }
}

@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="supplier-payment-show-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">Paiement fournisseur</p>
                <h1 id="supplier-payment-show-title">{{ $supplierPayment->supplier_name }}</h1>
                <p>{{ $supplierPayment->service_name }} · {{ number_format((float) $supplierPayment->amount, 2, ',', ' ') }} {{ $supplierPayment->currency }}</p>
            </div>
            <div class="dossiers-page-actions">
                <a href="{{ route('supplier-payments.edit', $supplierPayment) }}" class="voyage-action voyage-action-edit" aria-label="Modifier le paiement" title="Modifier">
                    <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                </a>
                <a href="{{ route('supplier-payments.index') }}" class="button button-secondary">Retour</a>
            </div>
        </header>

        <div class="activites-summary">
            <div>
                <dt>Date à payer</dt>
                <dd>{{ $supplierPayment->due_date?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt>Date de paiement</dt>
                <dd>{{ $supplierPayment->paid_date?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt>Statut</dt>
                <dd>{{ \App\Models\SupplierPayment::PAYMENT_STATUSES[$supplierPayment->payment_status] ?? $supplierPayment->payment_status }}</dd>
            </div>
        </div>

        <div class="voyages-list-panel">
            <div class="voyages-list-heading">
                <h2>Documents du paiement</h2>
            </div>

            <div class="grid gap-3 p-4">
                @foreach ($documents as $document)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-rounded text-slate-500" aria-hidden="true">{{ $document['icon'] }}</span>
                            <div>
                                <strong class="block">{{ $document['label'] }}</strong>
                                <span class="page-subtitle">
                                    {{ $document['path'] ? 'Document ajouté' : 'Aucun document ajouté' }}
                                </span>
                            </div>
                        </div>

                        @if ($document['url'])
                            <div class="dossiers-document-actions">
                                <a href="{{ $document['url'] }}" target="_blank" rel="noopener" class="button button-secondary">
                                    <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                                    Voir
                                </a>
                                <a href="{{ $document['url'].'?download=1' }}" class="button button-primary">
                                    <span class="material-symbols-rounded" aria-hidden="true">download</span>
                                    Télécharger
                                </a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection

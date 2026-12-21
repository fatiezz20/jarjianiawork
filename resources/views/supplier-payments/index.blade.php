@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="supplier-payments-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">Services &amp; Prestataires</p>
                <h1 id="supplier-payments-title">Paiements fournisseurs</h1>
                <p>Suivez les acomptes, soldes, contrats et documents des prestataires.</p>
            </div>
            <a href="{{ route('supplier-payments.create') }}" class="button button-primary">
                <span class="material-symbols-rounded" aria-hidden="true">add</span>
                Ajouter un paiement
            </a>
        </header>

        @if (session('success'))
            <p class="voyages-flash" role="status">{{ session('success') }}</p>
        @endif

        <form method="GET" action="{{ route('supplier-payments.index') }}" class="activites-fields supplier-payments-filters">
            <div class="field">
                <label for="payment-voyage">Voyage</label>
                <select id="payment-voyage" name="voyage_id" onchange="this.form.elements.groupe_id.value = ''; this.form.requestSubmit()">
                    <option value="">Tous les voyages</option>
                    @foreach ($voyages as $voyage)
                        <option value="{{ $voyage->id }}" @selected(($filters['voyage_id'] ?? null) === $voyage->id)>{{ $voyage->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="payment-groupe">Groupe</label>
                <select id="payment-groupe" name="groupe_id" onchange="this.form.requestSubmit()" @disabled($groupes->isEmpty())>
                    <option value="">Tous les groupes</option>
                    @foreach ($groupes as $groupe)
                        <option value="{{ $groupe->id }}" @selected(($filters['groupe_id'] ?? null) === $groupe->id)>{{ $groupe->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="payment-service">Service</label>
                <select id="payment-service" name="service_type" onchange="this.form.requestSubmit()">
                    <option value="">Tous les services</option>
                    @foreach (\App\Models\SupplierPayment::SERVICE_TYPES as $type => $label)
                        <option value="{{ $type }}" @selected(($filters['service_type'] ?? null) === $type)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="payment-status">Statut</label>
                <select id="payment-status" name="payment_status" onchange="this.form.requestSubmit()">
                    <option value="">Tous les statuts</option>
                    @foreach (\App\Models\SupplierPayment::PAYMENT_STATUSES as $status => $label)
                        <option value="{{ $status }}" @selected(($filters['payment_status'] ?? null) === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="voyages-table-wrap" tabindex="0" role="region" aria-label="Paiements fournisseurs">
            <table class="voyages-table">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Prestataire</th>
                        <th>Voyage / Groupe</th>
                        <th>Ville</th>
                        <th>Paiement</th>
                        <th>Montant</th>
                        <th>Date à payer</th>
                        <th>Date de paiement</th>
                        <th>Contrat</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>
                                <strong>{{ \App\Models\SupplierPayment::SERVICE_TYPES[$payment->service_type] ?? $payment->service_type }}</strong>
                                <small class="block text-slate-500">{{ $payment->service_name }}</small>
                            </td>
                            <td>{{ $payment->supplier_name }}</td>
                            <td>
                                {{ $payment->voyage?->nom ?? '—' }}
                                @if ($payment->groupe)
                                    <small class="block text-slate-500">{{ $payment->groupe->nom }}</small>
                                @endif
                            </td>
                            <td>{{ $payment->city ?: '—' }}</td>
                            <td>{{ \App\Models\SupplierPayment::PAYMENT_TYPES[$payment->payment_type] ?? $payment->payment_type }}</td>
                            <td>{{ number_format((float) $payment->amount, 2, ',', ' ') }} {{ $payment->currency }}</td>
                            <td>{{ $payment->due_date?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $payment->paid_date?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ \App\Models\SupplierPayment::CONTRACT_STATUSES[$payment->contract_status] ?? $payment->contract_status }}</td>
                            <td><span class="voyages-status">{{ \App\Models\SupplierPayment::PAYMENT_STATUSES[$payment->payment_status] ?? $payment->payment_status }}</span></td>
                            <td>
                                <div class="voyages-row-actions">
                                    <a href="{{ route('supplier-payments.show', $payment) }}" class="voyage-action voyage-action-edit" aria-label="Voir les documents du paiement" title="Documents">
                                        <span class="material-symbols-rounded" aria-hidden="true">description</span>
                                    </a>
                                    <a href="{{ route('supplier-payments.edit', $payment) }}" class="voyage-action voyage-action-edit" aria-label="Modifier le paiement" title="Modifier">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                    </a>
                                    <form method="POST" action="{{ route('supplier-payments.destroy', $payment) }}" onsubmit="return confirm('Supprimer ce paiement fournisseur ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="voyage-action voyage-action-delete" aria-label="Supprimer le paiement" title="Supprimer">
                                            <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="voyages-empty-state">
                                    <strong>Aucun paiement fournisseur</strong>
                                    <span>Les paiements ajoutés apparaîtront ici.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="voyages-pagination">{{ $payments->links() }}</div>
        @endif
    </section>
@endsection

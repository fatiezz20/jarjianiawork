@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="supplier-payment-edit-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">Services &amp; Prestataires</p>
                <h1 id="supplier-payment-edit-title">Modifier le paiement fournisseur</h1>
                <p>{{ $payment->supplier_name }} · {{ $payment->service_name }}</p>
            </div>
            <a href="{{ route('supplier-payments.index') }}" class="button button-secondary">Retour</a>
        </header>

        @include('supplier-payments.form', [
            'action' => route('supplier-payments.update', $payment),
            'method' => 'PUT',
            'submitLabel' => 'Enregistrer les modifications',
        ])
    </section>
@endsection

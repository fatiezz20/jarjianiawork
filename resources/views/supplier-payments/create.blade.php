@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="supplier-payment-create-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">Services &amp; Prestataires</p>
                <h1 id="supplier-payment-create-title">Ajouter un paiement fournisseur</h1>
                <p>Sélectionnez un service existant ou ajoutez un service personnalisé.</p>
            </div>
            <a href="{{ route('supplier-payments.index') }}" class="button button-secondary">Retour</a>
        </header>

        @include('supplier-payments.form', [
            'action' => route('supplier-payments.store'),
            'method' => 'POST',
            'submitLabel' => 'Ajouter le paiement',
        ])
    </section>
@endsection

@php
    $selectedSourceKey = old(
        'source_key',
        $payment->source_type && $payment->source_id
            ? $payment->source_type.':'.$payment->source_id
            : 'autre'
    );
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="voyages-form">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="voyages-form-grid">
        <div class="field">
            <label for="service_type">Type de service</label>
            <select id="service_type" name="service_type" required>
                @foreach (\App\Models\SupplierPayment::SERVICE_TYPES as $type => $label)
                    <option value="{{ $type }}" @selected(old('service_type', $payment->service_type) === $type)>{{ $label }}</option>
                @endforeach
            </select>
            @error('service_type')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="source_key">Nom du service</label>
            <select id="source_key" name="source_key">
                <option value="">Choisir un service</option>
                @foreach ($sources as $source)
                    @if ($source['key'] !== 'autre')
                        <option value="{{ $source['key'] }}"
                            data-service-type="{{ $source['service_type'] }}"
                            data-service-name="{{ $source['service_name'] }}"
                            data-supplier-name="{{ $source['supplier_name'] }}"
                            data-source-type="{{ $source['source_type'] }}"
                            data-source-id="{{ $source['source_id'] }}"
                            data-voyage-id="{{ $source['voyage_id'] }}"
                            data-groupe-id="{{ $source['groupe_id'] }}"
                            data-group-date="{{ $source['group_date'] }}"
                            data-city="{{ $source['city'] }}"
                            data-currency="{{ $source['currency'] }}"
                            @selected($selectedSourceKey === $source['key'])>
                            {{ $source['service_name'] ?: 'À renseigner' }}
                        </option>
                    @endif
                @endforeach
            </select>
            <input id="custom_service_name" name="custom_service_name" type="text"
                value="{{ old('custom_service_name', $payment->source_type === null ? $payment->service_name : '') }}"
                maxlength="255" placeholder="Nom du service personnalisé" hidden>
            <input id="service_name" name="service_name" type="hidden" value="{{ old('service_name', $payment->service_name) }}">
            @error('service_name')<span class="voyages-field-error">{{ $message }}</span>@enderror
            @error('custom_service_name')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="supplier_name">Nom du fournisseur</label>
            <input id="supplier_name" name="supplier_name" type="text" value="{{ old('supplier_name', $payment->supplier_name) }}" maxlength="255" required>
            @error('supplier_name')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="payment-voyage-form">Voyage</label>
            <select id="payment-voyage-form" name="voyage_id">
                <option value="">Aucun voyage</option>
                @foreach ($voyages as $voyage)
                    <option value="{{ $voyage->id }}" @selected(old('voyage_id', $payment->voyage_id) === $voyage->id)>{{ $voyage->nom }}</option>
                @endforeach
            </select>
            @error('voyage_id')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="groupe_id">Groupe</label>
            <select id="groupe_id" name="groupe_id">
                <option value="">Aucun groupe</option>
                @foreach ($groupes as $groupe)
                    <option value="{{ $groupe->id }}" data-voyage-id="{{ $groupe->voyage_id }}" @selected(old('groupe_id', $payment->groupe_id) === $groupe->id)>
                        {{ $groupe->nom }}
                    </option>
                @endforeach
            </select>
            @error('groupe_id')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="group_date">Date du groupe / service</label>
            <input id="group_date" name="group_date" type="date" value="{{ old('group_date', $payment->group_date?->toDateString()) }}">
            @error('group_date')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="city">Ville</label>
            <input id="city" name="city" type="text" value="{{ old('city', $payment->city) }}" maxlength="150">
            @error('city')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="payment_type">Type de paiement</label>
            <select id="payment_type" name="payment_type" required>
                @foreach (\App\Models\SupplierPayment::PAYMENT_TYPES as $type => $label)
                    <option value="{{ $type }}" @selected(old('payment_type', $payment->payment_type) === $type)>{{ $label }}</option>
                @endforeach
            </select>
            @error('payment_type')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="amount">Montant</label>
            <input id="amount" name="amount" type="number" min="0" step="0.01" value="{{ old('amount', $payment->amount) }}" required>
            @error('amount')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="currency">Devise</label>
            <select id="currency" name="currency" required>
                @foreach (['MAD','EUR','USD','MYR','AED','TND','SAR','TRY','GBP','JPY','CNY'] as $currency)
                    <option value="{{ $currency }}" @selected(old('currency', $payment->currency) === $currency)>{{ $currency }}</option>
                @endforeach
            </select>
            @error('currency')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="due_date">Date à payer</label>
            <input id="due_date" name="due_date" type="date" value="{{ old('due_date', $payment->due_date?->toDateString()) }}">
            @error('due_date')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="paid_date">Date où le service est payé</label>
            <input id="paid_date" name="paid_date" type="date" value="{{ old('paid_date', $payment->paid_date?->toDateString()) }}">
            @error('paid_date')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="payment_status">Statut du paiement</label>
            <select id="payment_status" name="payment_status" required>
                @foreach (\App\Models\SupplierPayment::PAYMENT_STATUSES as $status => $label)
                    <option value="{{ $status }}" @selected(old('payment_status', $payment->payment_status) === $status)>{{ $label }}</option>
                @endforeach
            </select>
            @error('payment_status')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="contract_status">État du contrat</label>
            <select id="contract_status" name="contract_status" required>
                @foreach (\App\Models\SupplierPayment::CONTRACT_STATUSES as $status => $label)
                    <option value="{{ $status }}" @selected(old('contract_status', $payment->contract_status) === $status)>{{ $label }}</option>
                @endforeach
            </select>
            @error('contract_status')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="signature_date">Date de signature</label>
            <input id="signature_date" name="signature_date" type="date" value="{{ old('signature_date', $payment->signature_date?->toDateString()) }}">
            @error('signature_date')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="invoice">Facture fournisseur</label>
            <input id="invoice" name="invoice" type="file" accept=".pdf,.jpg,.jpeg,.png">
            @error('invoice')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="contract">Contrat</label>
            <input id="contract" name="contract" type="file" accept=".pdf,.jpg,.jpeg,.png">
            @error('contract')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="receipt">Reçu / preuve de paiement</label>
            <input id="receipt" name="receipt" type="file" accept=".pdf,.jpg,.jpeg,.png">
            @error('receipt')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field field-wide">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="4" maxlength="6000">{{ old('notes', $payment->notes) }}</textarea>
            @error('notes')<span class="voyages-field-error">{{ $message }}</span>@enderror
        </div>

        <input type="hidden" id="source_type" name="source_type" value="{{ old('source_type', $payment->source_type) }}">
        <input type="hidden" id="source_id" name="source_id" value="{{ old('source_id', $payment->source_id) }}">
    </div>

    <div class="voyages-form-actions">
        <button type="submit" class="button button-primary">
            <span class="material-symbols-rounded" aria-hidden="true">save</span>
            {{ $submitLabel }}
        </button>
        <a href="{{ route('supplier-payments.index') }}" class="button button-secondary">Annuler</a>
    </div>
</form>

<script>
    const sourceSelect = document.querySelector('#source_key');
    const voyageSelect = document.querySelector('#payment-voyage-form');
    const groupSelect = document.querySelector('#groupe_id');
    const serviceTypeSelect = document.querySelector('#service_type');
    const customServiceName = document.querySelector('#custom_service_name');
    const hiddenServiceName = document.querySelector('#service_name');

    const applyServiceType = () => {
        if (!serviceTypeSelect || !sourceSelect) {
            return;
        }

        const type = serviceTypeSelect.value;
        const isCustom = type === 'autre';
        sourceSelect.hidden = isCustom;
        sourceSelect.disabled = isCustom;
        sourceSelect.parentElement.hidden = false;
        customServiceName.hidden = !isCustom;
        customServiceName.disabled = !isCustom;

        if (isCustom) {
            sourceSelect.value = '';
            hiddenServiceName.value = '';
            document.querySelector('#source_type').value = '';
            document.querySelector('#source_id').value = '';
        } else {
            let matchingOptionFound = false;

            Array.from(sourceSelect.options).forEach(option => {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                const matches = option.dataset.serviceType === type;
                option.hidden = !matches;
                if (matches && option.value === sourceSelect.value) {
                    matchingOptionFound = true;
                }
            });

            if (!matchingOptionFound) {
                sourceSelect.value = '';
                hiddenServiceName.value = '';
            }
        }
    };

    if (serviceTypeSelect) {
        serviceTypeSelect.addEventListener('change', applyServiceType);
    }

    const filterGroups = () => {
        if (!voyageSelect || !groupSelect) {
            return;
        }

        const voyageId = voyageSelect.value;
        let matchingGroupFound = false;

        Array.from(groupSelect.options).forEach(option => {
            if (!option.value) {
                option.hidden = false;
                return;
            }

            const matches = !voyageId || option.dataset.voyageId === voyageId;
            option.hidden = !matches;
            if (matches && option.value === groupSelect.value) {
                matchingGroupFound = true;
            }
        });

        if (voyageId && !matchingGroupFound && groupSelect.value) {
            groupSelect.value = '';
        }
    };

    if (voyageSelect) {
        voyageSelect.addEventListener('change', filterGroups);
    }

    filterGroups();

    if (sourceSelect) {
        sourceSelect.addEventListener('change', () => {
            const option = sourceSelect.options[sourceSelect.selectedIndex];
            if (!option || !option.value) {
                document.querySelector('#source_type').value = '';
                document.querySelector('#source_id').value = '';
                hiddenServiceName.value = '';
                return;
            }

            document.querySelector('#service_type').value = option.dataset.serviceType || '';
            document.querySelector('#service_name').value = option.dataset.serviceName || '';
            document.querySelector('#supplier_name').value = option.dataset.supplierName || '';
            document.querySelector('#payment-voyage-form').value = option.dataset.voyageId || '';
            filterGroups();
            document.querySelector('#groupe_id').value = option.dataset.groupeId || '';
            document.querySelector('#group_date').value = option.dataset.groupDate || '';
            document.querySelector('#city').value = option.dataset.city || '';
            document.querySelector('#currency').value = option.dataset.currency || document.querySelector('#currency').value;
            document.querySelector('#source_type').value = option.dataset.sourceType || '';
            document.querySelector('#source_id').value = option.dataset.sourceId || '';
        });
    }

    if (customServiceName) {
        customServiceName.addEventListener('input', () => {
            hiddenServiceName.value = customServiceName.value;
        });
    }

    applyServiceType();
</script>

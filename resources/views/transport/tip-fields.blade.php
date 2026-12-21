<form class="transport-block-body" method="POST" action="{{ $tip ? route('transport.tips.update', [$transport, $tip]) : route('transport.tips.store', $transport) }}">
    @csrf
    @if ($tip)@method('PUT')@endif
    <div class="transport-selects">
        <label class="field">Nom du chauffeur <input name="nom_chauffeur" maxlength="150" value="{{ $tip?->nom_chauffeur }}"></label>
        <label class="field">Montant <input type="number" name="montant" min="0.0001" step="0.0001" value="{{ $tip?->montant }}" required></label>
        <label class="field">Devise <input name="devise" value="{{ $tip?->devise ?? $transport->devise }}" pattern="[A-Z]{3}" maxlength="3" required></label>
        <label class="field">Date de versement <input type="date" name="date_versement" value="{{ $tip?->date_versement?->format('Y-m-d') }}"></label>
    </div>
    <label class="field">Notes internes <textarea name="notes" rows="2" maxlength="4000">{{ $tip?->notes }}</textarea></label>
    <div><button type="submit" class="button button-secondary">Enregistrer le pourboire</button></div>
</form>

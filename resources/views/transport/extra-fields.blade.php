<details>
    <summary>{{ $jour ? '+ Ajouter Extra Trajet' : '+ Ajouter une journée EXTRA' }}</summary>
    <form class="transport-block-body" action="{{ route('transport.extras.store', $transport) }}" method="POST">
        @csrf
        @if ($jour)<input type="hidden" name="transport_jour_id" value="{{ $jour->id }}">@endif
        <div class="transport-selects">
            <label class="field">Date <input type="date" name="date" value="{{ $jour?->date->format('Y-m-d') }}" required></label>
            <label class="field">Description du trajet <input name="description" maxlength="255" required></label>
        </div>
        <label class="field">Lieux ou itinéraire <textarea name="itineraire" rows="2" maxlength="4000"></textarea></label>
        <label class="field">Notes internes <textarea name="notes" rows="2" maxlength="4000"></textarea></label>
        <div><button type="submit" class="button button-secondary">Enregistrer l’EXTRA</button></div>
    </form>
</details>

<label class="field" data-prix-mode="journalier" @if ($mode !== 'journalier') hidden @endif>
    Prix du jour ({{ $transport->devise }})
    <input type="number" min="0" max="9999999999.9999" step="0.0001"
        name="jours[{{ $jour['id'] }}][prix]" data-prix-devise="{{ $transport->devise }}" @disabled($mode !== 'journalier')
        aria-describedby="jour-{{ $jour['id'] }}"
        value="{{ $valeurDevis('jours.'.$jour['id'].'.prix', $etat['prixJours']->get($jour['id'])?->prix) }}">
</label>

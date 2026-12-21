<div class="voyages-form-grid">
    @foreach (['nom' => 'Nom de l’hôtel', 'ville' => 'Ville', 'pays' => 'Pays', 'etoiles' => 'Étoiles', 'google_maps_url' => 'Lien Google Maps', 'notes' => 'Notes sur l’hôtel'] as $champ => $label)
        @php
            $name = $prefix === '' ? $champ : $prefix.'['.$champ.']';
            $key = $prefix === '' ? $champ : $prefix.'.'.$champ;
            $value = old($key, $hotel?->$champ);
            $value = is_scalar($value) ? $value : '';
        @endphp
        <div @class(['field', 'field-wide' => in_array($champ, ['google_maps_url', 'notes'], true)])>
            <label for="hotel-{{ $champ }}">{{ $label }}</label>
            @if ($champ === 'notes')
                <textarea id="hotel-{{ $champ }}" name="{{ $name }}" maxlength="16000" rows="2">{{ $value }}</textarea>
            @elseif ($champ === 'etoiles')
                <input id="hotel-{{ $champ }}" name="{{ $name }}" type="number" min="1" max="5" step="1" value="{{ $value }}">
            @else
                <input id="hotel-{{ $champ }}" name="{{ $name }}" type="{{ $champ === 'google_maps_url' ? 'url' : 'text' }}" maxlength="{{ $champ === 'google_maps_url' ? 2048 : 255 }}" value="{{ $value }}" @required(in_array($champ, ['nom', 'ville'], true))>
            @endif
            @error($key) <span class="voyages-field-error" role="alert">{{ $message }}</span> @enderror
        </div>
    @endforeach
</div>

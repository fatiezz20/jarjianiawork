<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HotelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return self::hotelFields();
    }

    public static function hotelFields(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'ville' => ['required', 'string', 'max:255'],
            'pays' => ['nullable', 'string', 'max:255'],
            'etoiles' => ['nullable', 'integer', 'between:1,5'],
            'google_maps_url' => ['nullable', 'url:http,https', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:16000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Renseignez le nom de l’hôtel.',
            'ville.required' => 'Renseignez la ville.',
            'google_maps_url.url' => 'Saisissez un lien de localisation valide en HTTP ou HTTPS.',
        ];
    }
}

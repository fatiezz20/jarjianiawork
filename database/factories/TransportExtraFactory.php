<?php

namespace Database\Factories;

use App\Models\TransportExtra;
use App\Models\TransportJour;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransportExtra> */
class TransportExtraFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'transport_jour_id' => TransportJour::factory(),
            'transport_id' => fn (array $attributes): string => TransportJour::findOrFail($attributes['transport_jour_id'])->transport_id,
            'date' => '2027-08-21',
            'description' => 'Transfert supplémentaire',
            'statut' => 'en_attente',
        ];
    }
}

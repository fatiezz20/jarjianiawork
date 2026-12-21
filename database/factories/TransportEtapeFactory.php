<?php

namespace Database\Factories;

use App\Models\TransportEtape;
use App\Models\TransportJour;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransportEtape> */
class TransportEtapeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['transport_jour_id' => TransportJour::factory(), 'nom_lieu' => fake()->streetName(), 'ordre' => 1];
    }
}

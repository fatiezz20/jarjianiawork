<?php

namespace Database\Factories;

use App\Models\Transport;
use App\Models\TransportJour;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransportJour> */
class TransportJourFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['transport_id' => Transport::factory(), 'numero_jour' => 1, 'date' => '2027-08-21', 'titre' => fake()->city(), 'ordre' => 1];
    }
}

<?php

namespace Database\Factories;

use App\Models\Transport;
use App\Models\TransportZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransportZone> */
class TransportZoneFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['transport_id' => Transport::factory(), 'pays' => fake()->country(), 'ville' => fake()->city(), 'ordre' => 1];
    }
}

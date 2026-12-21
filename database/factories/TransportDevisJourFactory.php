<?php

namespace Database\Factories;

use App\Models\TransportDevis;
use App\Models\TransportDevisJour;
use App\Models\TransportJour;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransportDevisJour> */
class TransportDevisJourFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'transport_devis_id' => TransportDevis::factory()->state(['mode_tarification' => 'journalier']),
            'transport_jour_id' => fn (array $attributes): string => TransportJour::factory()->create([
                'transport_id' => TransportDevis::findOrFail($attributes['transport_devis_id'])->transport_id,
            ])->id,
            'prix' => '100.0000',
        ];
    }
}

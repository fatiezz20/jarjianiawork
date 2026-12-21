<?php

namespace Database\Factories;

use App\Models\TransportDevis;
use App\Models\TransportDevisExtra;
use App\Models\TransportExtra;
use App\Models\TransportJour;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransportDevisExtra> */
class TransportDevisExtraFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'transport_devis_id' => TransportDevis::factory(),
            'transport_extra_id' => function (array $attributes): string {
                $jour = TransportJour::factory()->create(['transport_id' => TransportDevis::findOrFail($attributes['transport_devis_id'])->transport_id]);

                return TransportExtra::factory()->for($jour, 'jour')->create()->id;
            },
            'prix_propose' => '25.0000',
            'devise' => 'MYR',
            'statut' => 'propose',
        ];
    }
}

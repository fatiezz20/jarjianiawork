<?php

namespace Database\Factories;

use App\Models\Transport;
use App\Models\TransportDevis;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransportDevis> */
class TransportDevisFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['transport_id' => Transport::factory(), 'type_devis' => 'initial', 'mode_tarification' => 'forfait', 'devise' => 'MYR', 'version' => 1, 'statut' => 'brouillon'];
    }
}

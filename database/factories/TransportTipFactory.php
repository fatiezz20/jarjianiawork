<?php

namespace Database\Factories;

use App\Models\Transport;
use App\Models\TransportTip;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransportTip> */
class TransportTipFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['transport_id' => Transport::factory(), 'montant' => '20.0000', 'devise' => 'MYR'];
    }
}

<?php

namespace Database\Factories;

use App\Models\TarifHotel;
use App\Models\VoyageHotel;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TarifHotel> */
class TarifHotelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'voyage_hotel_id' => VoyageHotel::factory(),
            'saison' => 'haute',
            'date_debut' => '2027-06-01',
            'date_fin' => '2027-08-31',
            'prix_nuit_triple' => '95.00',
            'prix_nuit_double' => '60.00',
            'prix_nuit_single' => '55.00',
            'devise' => 'EUR',
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Hotel;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Hotel> */
class HotelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nom' => fake()->unique()->company(),
            'ville' => fake()->city(),
            'pays' => 'Maroc',
            'etoiles' => 4,
        ];
    }
}

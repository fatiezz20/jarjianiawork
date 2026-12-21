<?php

namespace Database\Seeders;

use App\Models\TarifHotel;
use Illuminate\Database\Seeder;

class HotelModuleSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('testing')) {
            TarifHotel::factory()->create();
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Intervenant;
use Illuminate\Database\Seeder;

class IntervenantModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Intervenant::factory()->create(['prix' => '150.00', 'devise' => 'MYR']);
    }
}

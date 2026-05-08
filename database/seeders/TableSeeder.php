<?php

namespace Database\Seeders;

use App\Models\Table;
use Illuminate\Database\Seeder;

class TableSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            Table::create([
                'number' => (string) $i,
                'capacity' => rand(2, 6),
                'is_active' => true,
            ]);
        }
    }
}

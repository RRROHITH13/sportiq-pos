<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,  // 1. User first
            CategorySeeder::class,   // 2. Categories
            ProductSeeder::class,    // 3. Products (needs categories)
            SaleSeeder::class,       // 4. Sales (needs user + products)
        ]);
    }
}

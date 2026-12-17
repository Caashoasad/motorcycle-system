<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeds only required reference data (fee rules) and the first admin.
     * No fake business data: merchants, products and orders come from real use.
     */
    public function run(): void
    {
        $this->call([
            DeliveryFeeRuleSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}

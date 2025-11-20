<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('products')->insert([
            ['id' => 1, 'name' => 'Starter Plan', 'price' => 9900, 'currency' => 'MYR'],
            ['id' => 2, 'name' => 'Pro Plan', 'price' => 19900, 'currency' => 'MYR'],
        ]);
    }
}

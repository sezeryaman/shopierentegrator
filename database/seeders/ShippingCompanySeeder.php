<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ShippingCompany;

class ShippingCompanySeeder extends Seeder
{
    public function run(): void
    {
        $companies = [
            'MNG', 'Yurtiçi', 'Sürat', 'Aras', 'PTT', 'Hepsijet'
        ];
        foreach ($companies as $name) {
            ShippingCompany::firstOrCreate(['name' => $name]);
        }
    }
} 
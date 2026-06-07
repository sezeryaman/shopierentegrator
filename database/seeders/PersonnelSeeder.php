<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Personnel;
use Illuminate\Support\Facades\Hash;
use App\Providers\RouteServiceProvider;

class PersonnelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Personnel::create([
            'name' => 'Test Personel',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'position' => 'Satış Temsilcisi',
            'is_active' => true,
        ]);
    }
} 
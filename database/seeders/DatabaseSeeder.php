<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'JapaMart',
            'username' => 'japamart',
            'email' => 'japamart@gmail.com',
            'password' => Hash::make('japamart'),
            'role' => 'admin',
        ]);
    }
}

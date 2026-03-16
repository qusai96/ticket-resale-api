<?php

namespace Database\Seeders;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $regularSeller = User::factory()->create([
            'name' => 'Regular Seller',
            'email' => 'regular@example.com',
            'subscription_type' => 'regular',
        ]);

        User::factory()->create([
            'name' => 'Premium Buyer',
            'email' => 'premium@example.com',
            'subscription_type' => 'premium',
        ]);

        Ticket::factory()->count(5)->create([
            'owner_id' => $regularSeller->id,
        ]);
    }
}

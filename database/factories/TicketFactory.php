<?php

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_name' => fake()->words(3, true),
            'original_price' => fake()->randomFloat(2, 50, 500),
            'owner_id' => User::factory(),
        ];
    }
}

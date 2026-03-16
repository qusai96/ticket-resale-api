<?php

namespace Tests\Feature;

use App\Events\ResaleListingPurchased;
use App\Models\ResaleListing;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ResaleListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_resale_listing(): void
    {
        $seller = User::factory()->create(['subscription_type' => 'regular']);
        $ticket = Ticket::factory()->create([
            'owner_id' => $seller->id,
            'original_price' => 100,
        ]);

        Sanctum::actingAs($seller);

        $response = $this->postJson('/api/tickets/resell', [
            'ticket_id' => $ticket->id,
            'pricing_mode' => 'flexible',
            'seller_price' => 110,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.ticket_id', $ticket->id)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.final_price', 110);
    }

    public function test_resale_listing_fails_when_price_is_outside_subscription_range(): void
    {
        $seller = User::factory()->create(['subscription_type' => 'regular']);
        $ticket = Ticket::factory()->create([
            'owner_id' => $seller->id,
            'original_price' => 100,
        ]);

        Sanctum::actingAs($seller);

        $response = $this->postJson('/api/tickets/resell', [
            'ticket_id' => $ticket->id,
            'pricing_mode' => 'flexible',
            'seller_price' => 130,
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['seller_price']);
    }

    public function test_user_can_buy_listing_and_ownership_is_transferred(): void
    {
        Event::fake([ResaleListingPurchased::class]);

        $seller = User::factory()->create(['subscription_type' => 'premium']);
        $buyer = User::factory()->create(['subscription_type' => 'black']);
        $ticket = Ticket::factory()->create([
            'owner_id' => $seller->id,
            'original_price' => 200,
        ]);

        $listing = ResaleListing::query()->create([
            'ticket_id' => $ticket->id,
            'seller_id' => $seller->id,
            'pricing_mode_used' => 'flexible',
            'seller_entered_price' => 220,
            'final_price' => 220,
            'status' => 'active',
        ]);

        Sanctum::actingAs($buyer);

        $response = $this->postJson("/api/resale-listings/{$listing->id}/buy");

        $response
            ->assertOk()
            ->assertJsonPath('data.status', 'sold')
            ->assertJsonPath('data.buyer_id', $buyer->id);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'owner_id' => $buyer->id,
        ]);

        $this->assertDatabaseHas('resale_listings', [
            'id' => $listing->id,
            'status' => 'sold',
            'buyer_id' => $buyer->id,
        ]);

        Event::assertDispatched(ResaleListingPurchased::class);
    }
}

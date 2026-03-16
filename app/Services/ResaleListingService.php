<?php

namespace App\Services;

use App\Models\ResaleListing;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Pricing\ResalePriceCalculator;
use Illuminate\Validation\ValidationException;

class ResaleListingService
{
    public function __construct(
        private readonly ResalePriceCalculator $priceCalculator
    ) {}

    public function create(User $seller, int $ticketId, string $pricingMode, float $sellerPrice): ResaleListing
    {
        $ticket = Ticket::query()->findOrFail($ticketId);

        if ((int) $ticket->owner_id !== (int) $seller->id) {
            throw ValidationException::withMessages([
                'ticket_id' => ['You can only resell tickets that you own.'],
            ]);
        }

        $alreadyActive = ResaleListing::query()
            ->where('ticket_id', $ticket->id)
            ->where('status', 'active')
            ->exists();

        if ($alreadyActive) {
            throw ValidationException::withMessages([
                'ticket_id' => ['This ticket already has an active resale listing.'],
            ]);
        }

        $price = $this->priceCalculator->calculate(
            ticket: $ticket,
            subscriptionType: $seller->subscription_type,
            pricingMode: $pricingMode,
            sellerPrice: $sellerPrice
        );

        return ResaleListing::query()->create([
            'ticket_id' => $ticket->id,
            'seller_id' => $seller->id,
            'pricing_mode_used' => $pricingMode,
            'seller_entered_price' => $price['seller_entered_price'],
            'final_price' => $price['final_price'],
            'status' => 'active',
        ]);
    }
}

<?php

namespace App\Services\Pricing;

use App\Models\Ticket;
use Illuminate\Validation\ValidationException;

class ResalePriceCalculator
{
    private const SUBSCRIPTION_LIMITS = [
        'regular' => ['min' => 0.8, 'max' => 1.2],
        'premium' => ['min' => 0.7, 'max' => 1.4],
        'black' => ['min' => 0.5, 'max' => 2.0],
    ];

    /**
     * @return array{final_price: float, seller_entered_price: float}
     */
    public function calculate(
        Ticket $ticket,
        string $subscriptionType,
        string $pricingMode,
        float $sellerPrice
    ): array {
        if (! isset(self::SUBSCRIPTION_LIMITS[$subscriptionType])) {
            throw ValidationException::withMessages([
                'subscription_type' => ['Unsupported subscription type.'],
            ]);
        }

        $limits = self::SUBSCRIPTION_LIMITS[$subscriptionType];
        $originalPrice = (float) $ticket->original_price;

        if ($originalPrice <= 0) {
            throw ValidationException::withMessages([
                'ticket_id' => ['Ticket original price must be greater than zero.'],
            ]);
        }

        $entered = round($sellerPrice, 2);
        $finalPrice = $pricingMode === 'multiplier'
            ? round($originalPrice * $sellerPrice, 2)
            : $entered;

        $multiplier = $finalPrice / $originalPrice;

        if ($multiplier < $limits['min'] || $multiplier > $limits['max']) {
            throw ValidationException::withMessages([
                'seller_price' => [
                    sprintf(
                        'Price is outside allowed range for %s subscription (%.1fx to %.1fx).',
                        $subscriptionType,
                        $limits['min'],
                        $limits['max']
                    ),
                ],
            ]);
        }

        return [
            'final_price' => $finalPrice,
            'seller_entered_price' => $entered,
        ];
    }
}

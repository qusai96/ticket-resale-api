<?php

namespace App\Listeners;

use App\Events\ResaleListingPurchased;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class ProcessResalePurchase implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(ResaleListingPurchased $event): void
    {
        Log::info('Resale purchase processed.', [
            'listing_id' => $event->listing->id,
            'ticket_id' => $event->listing->ticket_id,
            'seller_id' => $event->listing->seller_id,
            'buyer_id' => $event->listing->buyer_id,
            'final_price' => $event->listing->final_price,
        ]);
    }
}

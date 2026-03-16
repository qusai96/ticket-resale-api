<?php

namespace App\Services;

use App\Events\ResaleListingPurchased;
use App\Models\ResaleListing;
use App\Models\User;
use App\Support\ResaleListingsCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResalePurchaseService
{
    public function buy(User $buyer, int $listingId): ResaleListing
    {
        $listing = DB::transaction(function () use ($buyer, $listingId): ResaleListing {
            $listing = ResaleListing::query()
                ->with('ticket')
                ->lockForUpdate()
                ->findOrFail($listingId);

            if ($listing->status !== 'active') {
                throw ValidationException::withMessages([
                    'listing' => ['Only active listings can be purchased.'],
                ]);
            }

            if ((int) $listing->seller_id === (int) $buyer->id) {
                throw ValidationException::withMessages([
                    'listing' => ['Buyer cannot be the seller.'],
                ]);
            }

            $listing->ticket->owner_id = $buyer->id;
            $listing->ticket->save();

            $listing->buyer_id = $buyer->id;
            $listing->status = 'sold';
            $listing->save();

            return $listing->fresh(['ticket', 'seller', 'buyer']);
        });

        ResaleListingsCache::flush();
        ResaleListingPurchased::dispatch($listing);

        return $listing;
    }
}

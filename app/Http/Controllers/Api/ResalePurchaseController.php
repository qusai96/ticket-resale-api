<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Resale\BuyResaleListingRequest;
use App\Http\Resources\ResaleListingResource;
use App\Models\ResaleListing;
use App\Services\ResalePurchaseService;

class ResalePurchaseController extends Controller
{
    public function __construct(
        private readonly ResalePurchaseService $purchaseService
    ) {}

    public function store(BuyResaleListingRequest $request, ResaleListing $listing)
    {
        $updatedListing = $this->purchaseService->buy(
            buyer: $request->user(),
            listingId: (int) $listing->id
        );

        return new ResaleListingResource($updatedListing);
    }
}

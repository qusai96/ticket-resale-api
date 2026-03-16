<?php

namespace App\Events;

use App\Models\ResaleListing;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ResaleListingPurchased
{
    use Dispatchable, SerializesModels;

    public function __construct(public ResaleListing $listing) {}
}

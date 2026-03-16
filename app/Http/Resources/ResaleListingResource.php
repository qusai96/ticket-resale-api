<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResaleListingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'seller_id' => $this->seller_id,
            'buyer_id' => $this->buyer_id,
            'pricing_mode_used' => $this->pricing_mode_used,
            'seller_entered_price' => (float) $this->seller_entered_price,
            'final_price' => (float) $this->final_price,
            'status' => $this->status,
            'ticket' => $this->whenLoaded('ticket', function (): array {
                return [
                    'id' => $this->ticket->id,
                    'event_name' => $this->ticket->event_name,
                    'original_price' => (float) $this->ticket->original_price,
                ];
            }),
            'created_at' => $this->created_at,
        ];
    }
}

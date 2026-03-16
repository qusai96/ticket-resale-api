<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResaleListing extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'seller_id',
        'buyer_id',
        'pricing_mode_used',
        'seller_entered_price',
        'final_price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'seller_entered_price' => 'decimal:2',
            'final_price' => 'decimal:2',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }
}

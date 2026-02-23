<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    protected $table = 'invoice_lines';

    protected $fillable = [
        'invoice_id',
        'name',
        'price',
        'quantity',
        'tax_rate',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
        'tax_rate' => 'decimal:2',
    ];

    protected $attributes = [
        'quantity' => 1,
        'tax_rate' => 0.21,
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function getTotalPriceAttribute(): float
    {
        return $this->price * $this->quantity;
    }

    public function __toString(): string
    {
        return $this->name . ' [x' . $this->quantity . ']: ' . $this->total_price;
    }
}

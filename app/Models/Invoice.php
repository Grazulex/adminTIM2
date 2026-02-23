<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $table = 'invoices';

    const STATUS_DRAFT = 0;
    const STATUS_OPEN = 1;
    const STATUS_CLOSED = 2;

    const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Concept',
        self::STATUS_OPEN => 'Open',
        self::STATUS_CLOSED => 'Betaald',
    ];

    protected $fillable = [
        'customer_id',
        'user_id',
        'location_id',
        'created',
        'term',
        'total',
        'total_with_discount',
        'discount',
        'discount_comment',
        'discount_type',
        'reference',
        'invoice_number',
        'paiement',
        'reference_paiement',
        'status',
    ];

    protected $casts = [
        'created' => 'datetime',
        'term' => 'date',
        'paiement' => 'date',
        'total' => 'decimal:2',
        'total_with_discount' => 'decimal:2',
        'discount' => 'decimal:2',
        'status' => 'integer',
    ];

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('id');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Inconnu';
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'gray',
            self::STATUS_OPEN => 'warning',
            self::STATUS_CLOSED => 'success',
            default => 'gray',
        };
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isOverdue(): bool
    {
        return $this->isOpen() && $this->term && $this->term->isPast();
    }

    public function getTotalDiscountDisplayAttribute(): string
    {
        if ($this->discount > 0) {
            return $this->discount . ' ' . $this->discount_type;
        }

        return '';
    }

    public function calculateTotals(): void
    {
        $total = $this->lines->sum(fn ($line) => $line->total_price);

        $totalWithDiscount = $total;
        if ($this->discount > 0) {
            if ($this->discount_type === '€') {
                $totalWithDiscount -= $this->discount;
            } else {
                $totalWithDiscount -= $totalWithDiscount * ($this->discount / 100);
            }
        }

        $this->total = $total;
        $this->total_with_discount = $totalWithDiscount;
    }

    public function getTotalVat(float $vatRate): float
    {
        return $this->lines
            ->where('tax_rate', $vatRate)
            ->sum(fn ($line) => $line->price * $line->quantity);
    }

    public function getTotalWithoutVat(float $vatRate): float
    {
        return $this->lines
            ->where('tax_rate', $vatRate)
            ->sum(fn ($line) => ($line->price / (1 + $vatRate)) * $line->quantity);
    }

    public function __toString(): string
    {
        return 'INVOICE(' . $this->id . ')' . $this->invoice_number . ' - ' . ($this->customer?->name ?? '');
    }
}

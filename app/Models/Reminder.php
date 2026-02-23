<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    protected $table = 'reminders';

    const TYPE_FIRST = 1;
    const TYPE_SECOND = 2;
    const TYPE_THIRD = 3;
    const TYPE_FOURTH = 4;

    const TYPE_LABELS = [
        self::TYPE_FIRST => '1e herinnering',
        self::TYPE_SECOND => '2e herinnering',
        self::TYPE_THIRD => '3e herinnering (+6,05€)',
        self::TYPE_FOURTH => '4e herinnering (+25€)',
    ];

    const TYPE_COSTS = [
        self::TYPE_FIRST => 0,
        self::TYPE_SECOND => 0,
        self::TYPE_THIRD => 6.05,
        self::TYPE_FOURTH => 25,
    ];

    protected $fillable = [
        'invoice_id',
        'created',
        'type',
    ];

    protected $casts = [
        'created' => 'datetime',
        'type' => 'integer',
    ];

    protected $attributes = [
        'type' => self::TYPE_FIRST,
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->type] ?? 'Inconnu';
    }

    public function getCostAttribute(): float
    {
        return self::TYPE_COSTS[$this->type] ?? 0;
    }

    public static function getNextType(Invoice $invoice): int
    {
        $lastReminder = $invoice->reminders()->orderByDesc('created')->first();

        if (! $lastReminder) {
            return self::TYPE_FIRST;
        }

        return match ($lastReminder->type) {
            self::TYPE_FIRST => self::TYPE_SECOND,
            self::TYPE_SECOND => self::TYPE_THIRD,
            self::TYPE_THIRD => self::TYPE_FOURTH,
            default => self::TYPE_FOURTH,
        };
    }

    public function __toString(): string
    {
        return ($this->created?->format('d-m-Y') ?? '') . ' (' . $this->type . ')';
    }
}

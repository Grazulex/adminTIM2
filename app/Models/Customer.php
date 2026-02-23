<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $table = 'customers';

    protected $fillable = [
        'company_id',
        'locale',
        'firstname',
        'lastname',
        'firstname_location',
        'lastname_location',
        'email',
        'vat',
        'adress1',
        'adress2',
        'adress3',
        'zip',
        'city',
        'country',
    ];

    protected $attributes = [
        'locale' => 'en_GB',
        'country' => 'BE',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function getNameAttribute(): string
    {
        $name = '';
        if ($this->lastname) {
            $name = $this->lastname;
            if ($this->firstname) {
                $name .= ' ' . $this->firstname;
            }
        } elseif ($this->firstname) {
            $name = $this->firstname;
        }

        return $name;
    }

    public function getInvoiceNameAttribute(): string
    {
        if ($this->lastname || $this->lastname_location) {
            $name = $this->lastname_location ?: $this->lastname;
            $first = $this->firstname_location ?: $this->firstname;
            if ($first) {
                $name .= ' ' . $first;
            }
        } else {
            $name = $this->firstname_location ?: ($this->firstname ?? '');
        }

        return $name;
    }

    public function getFullNameAttribute(): string
    {
        $name = $this->name;
        if ($name) {
            $address = trim(($this->adress1 ?? '') . ' ' . ($this->city ?? ''));
            return $name . ($address ? " ({$address})" : '');
        }

        return trim(($this->adress1 ?? '') . ' ' . ($this->city ?? ''));
    }

    public function __toString(): string
    {
        return $this->name;
    }
}

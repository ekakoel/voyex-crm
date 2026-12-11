<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;

class BookingAdditionalCharge extends Model
{
    public const STATUS_INCLUDED = 'included';
    public const STATUS_EXCLUDED = 'excluded';
    public const STATUS_PENDING = 'pending';

    public const STATUS_OPTIONS = [
        self::STATUS_INCLUDED,
        self::STATUS_EXCLUDED,
        self::STATUS_PENDING,
    ];

    protected $fillable = [
        'booking_id',
        'quotation_item_id',
        'description',
        'qty',
        'unit_price',
        'total',
        'currency_code',
        'status',
        'metadata',
    ];

    protected $casts = [
        'qty' => 'integer',
        'unit_price' => 'decimal:2',
        'total' => 'decimal:2',
        'metadata' => 'array',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function quotationItem()
    {
        return $this->belongsTo(QuotationItem::class);
    }

    public function isIncluded(): bool
    {
        return (string) $this->status === self::STATUS_INCLUDED;
    }
}

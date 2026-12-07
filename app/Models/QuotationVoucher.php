<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuotationVoucher extends Model
{
    public const STATUS_GENERATED = 'generated';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'voucher_number',
        'confirmation_code',
        'quotation_id',
        'provider_key',
        'provider_type',
        'provider_id',
        'vendor_id',
        'provider_name',
        'provider_address',
        'provider_contact',
        'tour_name',
        'total_pax',
        'status',
        'customer_snapshot',
        'provider_snapshot',
        'services_snapshot',
        'issued_at',
        'issued_by',
        'pdf_path',
        'source_hash',
    ];

    protected $casts = [
        'quotation_id' => 'integer',
        'provider_id' => 'integer',
        'vendor_id' => 'integer',
        'total_pax' => 'integer',
        'customer_snapshot' => 'array',
        'provider_snapshot' => 'array',
        'services_snapshot' => 'array',
        'issued_at' => 'datetime',
        'issued_by' => 'integer',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationVoucherItem::class);
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }
}

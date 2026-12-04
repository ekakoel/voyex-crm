<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationVoucherItem extends Model
{
    protected $fillable = [
        'quotation_voucher_id',
        'quotation_item_id',
        'serviceable_type',
        'serviceable_id',
        'day_number',
        'service_date',
        'description',
        'qty',
        'snapshot',
    ];

    protected $casts = [
        'quotation_voucher_id' => 'integer',
        'quotation_item_id' => 'integer',
        'serviceable_id' => 'integer',
        'day_number' => 'integer',
        'service_date' => 'date',
        'qty' => 'integer',
        'snapshot' => 'array',
    ];

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(QuotationVoucher::class, 'quotation_voucher_id');
    }

    public function quotationItem(): BelongsTo
    {
        return $this->belongsTo(QuotationItem::class);
    }

    public function serviceable(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo();
    }
}

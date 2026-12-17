<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceInstallment extends Model
{
    protected $fillable = [
        'invoice_id',
        'installment_number',
        'due_date',
        'amount_idr',
        'paid_amount_idr',
        'status',
        'last_reminded_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'amount_idr' => 'decimal:2',
        'paid_amount_idr' => 'decimal:2',
        'last_reminded_at' => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function balanceIdr(): float
    {
        return max((float) $this->amount_idr - (float) $this->paid_amount_idr, 0);
    }
}

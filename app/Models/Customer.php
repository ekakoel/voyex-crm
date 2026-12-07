<?php

namespace App\Models;

use App\Models\Concerns\HasAudit;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasAudit, HasFactory, LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'company_name',
        'code',
        'email',
        'phone',
        'address',
        'country',
        'customer_type',
        'created_by',
    ];

    public function activities()
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}

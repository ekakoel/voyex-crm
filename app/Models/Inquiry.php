<?php

namespace App\Models;

use App\Models\Concerns\HasAudit;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Inquiry extends Model
{
    use HasAudit, HasFactory, LogsActivity;
    use SoftDeletes;

    public const STATUS_OPTIONS = [
        'new_request',
        'need_customer_data',
        'registered',
        'assigned',
        'contacted',
        'waiting_customer',
        'qualified',
        'unqualified',
        'itinerary_in_progress',
        'quotation_in_progress',
        'quotation_sent',
        'under_negotiation',
        'accepted',
        'converted_to_booking',
        'completed',
        'lost',
        'cancelled',
        'expired',
    ];

    public const FINAL_STATUS = 'converted_to_booking';

    public const TERMINAL_STATUSES = [
        self::FINAL_STATUS,
        'completed',
        'lost',
        'cancelled',
        'expired',
        'unqualified',
    ];

    protected $fillable = [
        'inquiry_number',
        'customer_id',
        'source',
        'status',
        'priority',
        'assigned_to',
        'handled_by',
        'deadline',
        'notes',
        'reminder_enabled',
    ];

    protected $casts = [
        'deadline' => 'date',
    ];

    public function quotation()
    {
        return $this->hasOne(Quotation::class);
    }

    public function activeQuotation()
    {
        return $this->hasOne(Quotation::class)->whereNull('deleted_at');
    }

    public function quotations()
    {
        // Backward-compatible collection relation. The database and service layer
        // enforce that this collection contains at most one quotation.
        return $this->hasMany(Quotation::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function handledBy()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function followUps()
    {
        return $this->hasMany(InquiryFollowUp::class);
    }

    public function communications()
    {
        return $this->hasMany(InquiryCommunication::class);
    }

    public function activities()
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    public function itineraries()
    {
        return $this->belongsToMany(Itinerary::class, 'inquiry_itinerary_references', 'inquiry_id', 'itinerary_id')
            ->withPivot(['id', 'created_by', 'created_at', 'updated_at'])
            ->withTimestamps();
    }

    public function isFinal(): bool
    {
        return in_array((string) $this->status, self::TERMINAL_STATUSES, true);
    }

    public function hasLinkedQuotation(): bool
    {
        if ($this->relationLoaded('activeQuotation')) {
            return (bool) $this->activeQuotation;
        }

        if ($this->relationLoaded('quotations')) {
            return $this->quotations->where('deleted_at', null)->isNotEmpty();
        }

        return $this->activeQuotation()->exists();
    }

    public function hasLinkedDownstreamDocuments(): bool
    {
        return $this->quotations()->withTrashed()->exists()
            || DB::table('inquiry_itinerary_references')
                ->where('inquiry_id', $this->getKey())
                ->exists();
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (! empty($model->inquiry_number)) {
                return;
            }

            $dateKey = now()->format('ymd');
            $customerCode = Customer::query()
                ->whereKey($model->customer_id)
                ->value('code');

            $customerCode = strtoupper((string) $customerCode);
            $customerCode = preg_replace('/[^A-Z0-9]/', '', $customerCode) ?: 'CST';
            $customerCode = str_pad(substr($customerCode, 0, 3), 3, 'X');

            $sequence = self::nextDailySequence($dateKey);
            $model->inquiry_number = "INQ-{$customerCode}{$dateKey}{$sequence}";
        });

        static::saved(function () {
            self::flushInquiryCacheTag();
        });

        static::deleted(function () {
            self::flushInquiryCacheTag();
        });

        static::restored(function () {
            self::flushInquiryCacheTag();
        });
    }

    private static function flushInquiryCacheTag(): void
    {
        try {
            Cache::tags(['inquiries'])->flush();
        } catch (\BadMethodCallException $exception) {
            // Some cache stores (e.g. file/database) do not support tags.
            // Skip tagged flush to avoid breaking inquiry create/update flows.
        }
    }

    private static function nextDailySequence(string $dateKey): string
    {
        $date = now()->toDateString();
        $counter = self::query()->whereDate('created_at', $date)->count() + 1;

        while (true) {
            $suffix = self::numberToLetters($counter);
            $exists = self::query()
                ->whereDate('created_at', $date)
                ->where('inquiry_number', 'like', "%{$dateKey}{$suffix}")
                ->exists();
            if (! $exists) {
                return $suffix;
            }
            $counter++;
        }
    }

    private static function numberToLetters(int $number): string
    {
        $letters = '';
        while ($number > 0) {
            $mod = ($number - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $number = intdiv($number - 1, 26);
        }

        return $letters;
    }
}

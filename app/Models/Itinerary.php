<?php

namespace App\Models;

use App\Models\Concerns\HasAudit;
use App\Support\Workflow\QuotationStatusNormalizer;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Itinerary extends Model
{
    use HasAudit;
    use LogsActivity;
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_QUOTATION_GENERATED = 'quotation_generated';

    public const STATUS_REVISED = 'revised';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_CONVERTED = 'converted_to_booking';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUS_OPTIONS = [
        self::STATUS_DRAFT,
        self::STATUS_IN_REVIEW,
        self::STATUS_APPROVED,
        self::STATUS_PUBLISHED,
        self::STATUS_QUOTATION_GENERATED,
        self::STATUS_REVISED,
        self::STATUS_CONFIRMED,
        self::STATUS_CONVERTED,
        self::STATUS_CANCELLED,
        self::STATUS_ARCHIVED,
    ];

    public const FINAL_STATUS = self::STATUS_CONVERTED;

    protected $fillable = [
        'revision_of_id',
        'revision_number',
        'revision_reason',
        'revised_from_quotation_id',
        'inquiry_id',
        'created_by',
        'title',
        'destination',
        'destination_id',
        'arrival_transport_id',
        'departure_transport_id',
        'duration_days',
        'duration_nights',
        'description',
        'itinerary_include',
        'itinerary_exclude',
        'term_conditions',
        'tour_highlights',
        'is_active',
        'is_published',
        'status',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_published' => 'boolean',
        'revision_number' => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('active_visibility', function (Builder $query): void {
            $user = auth()->user();
            if (! $user || ! $user->hasRole('Super Admin')) {
                $query->where('is_active', true);
            }
        });
    }

    public function isFinal(): bool
    {
        return $this->status === self::FINAL_STATUS;
    }

    public function isPublished(): bool
    {
        return (bool) $this->is_published;
    }

    public function canBePublished(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_QUOTATION_GENERATED], true);
    }

    public function publish(): bool
    {
        if (! $this->canBePublished()) {
            return false;
        }

        $this->update([
            'is_published' => true,
            'status' => self::STATUS_PUBLISHED,
        ]);

        return true;
    }

    public function unpublish(): bool
    {
        if (! $this->isPublished()) {
            return false;
        }

        $this->update([
            'is_published' => false,
            'status' => self::STATUS_APPROVED,
        ]);

        return true;
    }

    public static function canTransition(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }

        $transitions = [
            self::STATUS_DRAFT => [
                self::STATUS_IN_REVIEW,
                self::STATUS_CANCELLED,
                self::STATUS_ARCHIVED,
            ],
            self::STATUS_IN_REVIEW => [
                self::STATUS_APPROVED,
                self::STATUS_DRAFT,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_APPROVED => [
                self::STATUS_PUBLISHED,
                self::STATUS_QUOTATION_GENERATED,
                self::STATUS_IN_REVIEW,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_PUBLISHED => [
                self::STATUS_QUOTATION_GENERATED,
                self::STATUS_APPROVED,
                self::STATUS_CONFIRMED,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_QUOTATION_GENERATED => [
                self::STATUS_REVISED,
                self::STATUS_PUBLISHED,
                self::STATUS_CONFIRMED,
                self::STATUS_CONVERTED,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_REVISED => [
                self::STATUS_IN_REVIEW,
                self::STATUS_QUOTATION_GENERATED,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_CONFIRMED => [
                self::STATUS_CONVERTED,
                self::STATUS_QUOTATION_GENERATED,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_CONVERTED => [
                self::STATUS_ARCHIVED,
            ],
            self::STATUS_CANCELLED => [
                self::STATUS_DRAFT,
                self::STATUS_ARCHIVED,
            ],
            self::STATUS_ARCHIVED => [],
        ];

        return in_array($to, $transitions[$from] ?? [], true);
    }

    public function transitionTo(string $newStatus, ?User $user = null): bool
    {
        if (! self::canTransition($this->status, $newStatus)) {
            return false;
        }

        $oldStatus = $this->status;
        $this->update(['status' => $newStatus]);

        if ($user) {
            $this->logStatusTransition($oldStatus, $newStatus, $user);
        }

        return true;
    }

    protected function logStatusTransition(string $from, string $to, User $user): void
    {
        ActivityLog::query()->create([
            'user_id' => $user->id,
            'module' => 'Itinerary',
            'action' => 'status_transition',
            'subject_id' => $this->id,
            'subject_type' => self::class,
            'properties' => [
                'from_status' => $from,
                'to_status' => $to,
                'action' => 'status_transition',
            ],
        ]);
    }

    public function syncLifecycleStatus(): void
    {
        $this->loadMissing('quotations:id,itinerary_id,status');

        $nextStatus = self::STATUS_DRAFT;
        if ($this->quotations->isNotEmpty()) {
            $finalQuotationStatuses = [
                'converted_to_booking',
                'booking_in_progress',
                'invoiced',
                'waiting_payment',
                'in_operation',
                'operation_adjustment',
                'finalized',
                'completed',
            ];
            $hasFinalQuotation = $this->quotations->contains(
                fn (Quotation $quotation): bool => in_array(
                    QuotationStatusNormalizer::normalize((string) ($quotation->status ?? '')),
                    $finalQuotationStatuses,
                    true
                )
            );
            $nextStatus = $hasFinalQuotation ? self::STATUS_CONVERTED : self::STATUS_QUOTATION_GENERATED;
        }

        if ((string) ($this->status ?? '') === $nextStatus) {
            return;
        }

        $this->update([
            'status' => $nextStatus,
        ]);
    }

    public function touristAttractions()
    {
        return $this->belongsToMany(TouristAttraction::class)
            ->withPivot(['day_number', 'start_time', 'end_time', 'travel_minutes_to_next', 'visit_order'])
            ->withTimestamps()
            ->orderByPivot('day_number')
            ->orderByPivot('visit_order');
    }

    public function itineraryActivities()
    {
        return $this->hasMany(ItineraryActivity::class)
            ->orderBy('day_number')
            ->orderBy('visit_order');
    }

    public function itineraryIslandTransfers()
    {
        return $this->hasMany(ItineraryIslandTransfer::class)
            ->orderBy('day_number')
            ->orderBy('visit_order');
    }

    public function itineraryFoodBeverages()
    {
        return $this->hasMany(ItineraryFoodBeverage::class)
            ->orderBy('day_number')
            ->orderBy('visit_order');
    }

    public function itineraryTransportUnits()
    {
        return $this->hasMany(ItineraryTransportUnit::class)
            ->orderBy('day_number');
    }

    public function dayPoints()
    {
        return $this->hasMany(ItineraryDayPoint::class)
            ->orderBy('day_number');
    }

    public function inquiry()
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function revisionOf()
    {
        return $this->belongsTo(self::class, 'revision_of_id');
    }

    public function revisions()
    {
        return $this->hasMany(self::class, 'revision_of_id');
    }

    public function revisedFromQuotation()
    {
        return $this->belongsTo(Quotation::class, 'revised_from_quotation_id');
    }

    public function inquiryReferences()
    {
        return $this->belongsToMany(Inquiry::class, 'inquiry_itinerary_references', 'itinerary_id', 'inquiry_id')
            ->withPivot(['id', 'created_by', 'created_at', 'updated_at'])
            ->withTimestamps();
    }

    public function destination()
    {
        return $this->belongsTo(Destination::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function quotation()
    {
        // Backward-compatible alias.
        return $this->latestQuotation();
    }

    public function latestQuotation()
    {
        return $this->hasOne(Quotation::class, 'itinerary_id')->latestOfMany('id');
    }

    public function quotations()
    {
        return $this->hasMany(Quotation::class, 'itinerary_id');
    }

    public function activities()
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    public function hotels()
    {
        if (Schema::hasTable('hotel_itinerary')) {
            return $this->belongsToMany(Hotel::class, 'hotel_itinerary', 'itinerary_id', 'hotel_id')
                ->withPivot(['day_number', 'night_count', 'room_count'])
                ->withTimestamps()
                ->orderByPivot('day_number')
                ->orderBy('name');
        }

        return $this->hasMany(Hotel::class, 'id', 'id')->whereRaw('1 = 0');
    }

    public function arrivalTransport()
    {
        return $this->belongsTo(Transport::class, 'arrival_transport_id');
    }

    public function departureTransport()
    {
        return $this->belongsTo(Transport::class, 'departure_transport_id');
    }
}

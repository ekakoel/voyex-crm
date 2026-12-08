<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingItemIssue extends Model
{
    public const STATUS_REPORTED = 'reported';
    public const STATUS_REVIEWING = 'reviewing';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'booking_id', 'booking_item_id', 'description', 'status', 'assigned_to',
        'action_note', 'resolution_note', 'reported_by', 'reviewed_by',
        'resolved_by', 'closed_by', 'reviewed_at', 'resolved_at', 'closed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function booking() { return $this->belongsTo(Booking::class); }
    public function bookingItem() { return $this->belongsTo(BookingItem::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function reporter() { return $this->belongsTo(User::class, 'reported_by'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function resolver() { return $this->belongsTo(User::class, 'resolved_by'); }
    public function closer() { return $this->belongsTo(User::class, 'closed_by'); }
}

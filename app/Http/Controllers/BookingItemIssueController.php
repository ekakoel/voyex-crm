<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingItemIssue;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingItemIssueController extends Controller
{
    public function store(Request $request, Booking $booking, BookingItem $bookingItem)
    {
        abort_unless($request->user()?->can('bookings.operation.dispatch'), 403);
        abort_unless((int) $bookingItem->booking_id === (int) $booking->id, 404);

        $data = $request->validate(['description' => ['required', 'string', 'max:5000']]);
        DB::transaction(function () use ($booking, $bookingItem, $data, $request): void {
            $issue = BookingItemIssue::query()->create([
                'booking_id' => $booking->id,
                'booking_item_id' => $bookingItem->id,
                'description' => trim($data['description']),
                'status' => BookingItemIssue::STATUS_REPORTED,
                'reported_by' => $request->user()->id,
            ]);
            $bookingItem->update(['dispatch_status' => BookingItem::DISPATCH_ISSUE, 'issue_note' => $issue->description]);
            $booking->logActivity('operation.item_issue_reported', $booking, [
                'booking_item_id' => $bookingItem->id, 'issue_id' => $issue->id, 'description' => $issue->description,
            ]);
        });

        return back()->with('success', ui_phrase('Issue reported successfully.'));
    }

    public function update(Request $request, Booking $booking, BookingItemIssue $issue)
    {
        abort_unless((int) $issue->booking_id === (int) $booking->id, 404);
        abort_unless($request->user()?->can('bookings.operation.dispatch'), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in([
                BookingItemIssue::STATUS_REVIEWING,
                BookingItemIssue::STATUS_IN_PROGRESS,
                BookingItemIssue::STATUS_RESOLVED,
                BookingItemIssue::STATUS_CLOSED,
            ])],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'action_note' => ['nullable', 'string', 'max:5000'],
            'resolution_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $next = $data['status'];
        $allowedTransitions = [
            BookingItemIssue::STATUS_REPORTED => [BookingItemIssue::STATUS_REVIEWING],
            BookingItemIssue::STATUS_REVIEWING => [BookingItemIssue::STATUS_REVIEWING, BookingItemIssue::STATUS_IN_PROGRESS],
            BookingItemIssue::STATUS_IN_PROGRESS => [BookingItemIssue::STATUS_IN_PROGRESS, BookingItemIssue::STATUS_RESOLVED],
            BookingItemIssue::STATUS_RESOLVED => [BookingItemIssue::STATUS_RESOLVED, BookingItemIssue::STATUS_CLOSED],
        ];
        if (! in_array($next, $allowedTransitions[$issue->status] ?? [], true)) {
            return back()->withErrors(['status' => ui_phrase('Please follow the issue steps in order: review, handle, resolve, then close.')]);
        }
        if ($next === BookingItemIssue::STATUS_IN_PROGRESS && empty($data['assigned_to'])) {
            return back()->withErrors(['assigned_to' => ui_phrase('Select a person responsible before starting the work.')]);
        }
        if (in_array($next, [BookingItemIssue::STATUS_RESOLVED, BookingItemIssue::STATUS_CLOSED], true) && trim((string) ($data['resolution_note'] ?? '')) === '') {
            return back()->withErrors(['resolution_note' => ui_phrase('Describe how the issue was resolved.')]);
        }

        DB::transaction(function () use ($issue, $data, $next, $request, $booking): void {
            $updates = [
                'status' => $next,
                'assigned_to' => $data['assigned_to'] ?? null,
                'action_note' => isset($data['action_note']) ? trim($data['action_note']) : $issue->action_note,
                'resolution_note' => isset($data['resolution_note']) ? trim($data['resolution_note']) : $issue->resolution_note,
            ];
            if ($next === BookingItemIssue::STATUS_REVIEWING && ! $issue->reviewed_at) {
                $updates['reviewed_by'] = $request->user()->id;
                $updates['reviewed_at'] = now();
            }
            if ($next === BookingItemIssue::STATUS_RESOLVED) {
                $updates['resolved_by'] = $request->user()->id;
                $updates['resolved_at'] = now();
            }
            if ($next === BookingItemIssue::STATUS_CLOSED) {
                $updates['closed_by'] = $request->user()->id;
                $updates['closed_at'] = now();
            }
            $issue->update($updates);
            $booking->logActivity('operation.item_issue_'.$next, $booking, [
                'booking_item_id' => $issue->booking_item_id, 'issue_id' => $issue->id,
                'status' => $next, 'assigned_to' => $issue->assigned_to,
            ]);
            if ($next === BookingItemIssue::STATUS_CLOSED) {
                $item = BookingItem::query()->with('voucher')->find($issue->booking_item_id);
                $hasOpenIssues = $item?->issues()
                    ->where('status', '!=', BookingItemIssue::STATUS_CLOSED)
                    ->exists() ?? false;

                if ($item && ! $hasOpenIssues && $item->dispatch_status === BookingItem::DISPATCH_ISSUE) {
                    $item->update([
                        'dispatch_status' => $item->voucher
                            ? BookingItem::DISPATCH_READY
                            : BookingItem::DISPATCH_PENDING,
                        'issue_note' => null,
                    ]);
                }
            }
        });

        return back()->with('success', ui_phrase('Issue follow-up updated.'));
    }
}

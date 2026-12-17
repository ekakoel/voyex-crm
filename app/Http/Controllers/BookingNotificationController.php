<?php

namespace App\Http\Controllers;

use App\Models\QuotationFollowUpNotification;
use App\Services\Quotation\QuotationFollowUpNotificationService;
use Illuminate\Http\Request;

class BookingNotificationController extends Controller
{
    public function __construct(
        private readonly QuotationFollowUpNotificationService $notificationService
    ) {}

    public function poll(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['enabled' => false, 'count' => 0, 'items' => []], 401);
        }

        return response()->json($this->notificationService->unreadBookingReviewPayloadForUser($user));
    }

    public function read(Request $request, QuotationFollowUpNotification $notification)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['ok' => false], 401);
        }

        if ((string) $notification->notification_type !== QuotationFollowUpNotification::TYPE_BOOKING_REVIEW_REQUIRED) {
            return response()->json(['ok' => false], 404);
        }

        $this->notificationService->markRead($notification, (int) $user->id);

        return response()->json(['ok' => true]);
    }
}

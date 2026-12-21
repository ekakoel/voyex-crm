<?php

namespace App\Http\Controllers;

use Illuminate\Notifications\DatabaseNotification as NotificationModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function read(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'notification_id' => ['required', 'uuid', 'exists:notifications,id'],
        ]);

        $notification = NotificationModel::query()
            ->where('id', $validated['notification_id'])
            ->where('notifiable_id', $user->id)
            ->where('notifiable_type', get_class($user))
            ->first();

        if (! $notification) {
            return response()->json(['success' => false, 'message' => 'Notification not found'], 404);
        }

        if (! $notification->read_at) {
            $notification->read_at = now();
            $notification->save();
        }

        return response()->json(['success' => true]);
    }
}

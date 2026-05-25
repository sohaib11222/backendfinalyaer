<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $items = Notification::query()
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(50);

        return response()->json([
            'status' => 'success',
            'data' => [
                'notifications' => $items,
            ],
        ]);
    }

    public function markAsRead(Request $request, Notification $notification)
    {
        $user = $request->user();

        if ((int) $notification->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $notification->is_read = true;
        $notification->save();

        return response()->json(['status' => 'success']);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ServiceReview;
use App\Support\Notifications\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceReviewsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $reviews = ServiceReview::query()
            ->where('buyer_user_id', $user->id)
            ->with([
                'service:id,name,provider_user_id',
                'service.provider:id,full_name',
                'service.provider.providerProfile:user_id,store_name,store_location,avatar_path',
            ])
            ->latest()
            ->paginate(20);

        return response()->json(['data' => $reviews]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ]);

        $appointment = Appointment::query()
            ->where('id', $data['appointment_id'])
            ->with(['service:id,provider_user_id', 'review:id,appointment_id'])
            ->first();

        if (!$appointment) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        if ((int) $appointment->buyer_user_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($appointment->review) {
            return response()->json(['message' => 'Review already exists for this appointment.'], 422);
        }

        if (!in_array((string) $appointment->status, ['accepted', 'completed'], true)) {
            return response()->json(['message' => 'This appointment cannot be reviewed yet.'], 422);
        }

        return DB::transaction(function () use ($appointment, $data, $user) {
            $review = ServiceReview::create([
                'appointment_id' => $appointment->id,
                'service_id' => $appointment->service_id,
                'buyer_user_id' => $user->id,
                'provider_user_id' => $appointment->provider_user_id,
                'rating' => (int) $data['rating'],
                'comment' => $data['comment'] ?? null,
            ]);

            NotificationService::create(
                (int) $appointment->provider_user_id,
                'New review received',
                'A buyer left a review on your service.',
                'review',
                ['review_id' => $review->id, 'appointment_id' => $appointment->id]
            );

            return response()->json([
                'data' => [
                    'review' => $review,
                ],
            ], 201);
        });
    }
}

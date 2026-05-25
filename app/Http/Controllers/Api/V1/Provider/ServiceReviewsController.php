<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Models\ServiceReview;
use App\Support\Notifications\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ServiceReviewsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $reviews = ServiceReview::query()
            ->where('provider_user_id', $user->id)
            ->with([
                'service:id,name,provider_user_id',
                'buyer:id,full_name',
                'buyer.buyerProfile:user_id,photo_path',
            ])
            ->latest()
            ->paginate(20);

        return response()->json(['data' => $reviews]);
    }

    public function reply(Request $request, ServiceReview $serviceReview)
    {
        $user = $request->user();

        if ((int) $serviceReview->provider_user_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'reply' => ['nullable', 'string', 'max:5000'],
        ]);

        $reply = isset($data['reply']) ? trim((string) $data['reply']) : '';

        $serviceReview->provider_reply = $reply !== '' ? $reply : null;
        $serviceReview->provider_replied_at = $serviceReview->provider_reply ? Carbon::now() : null;
        $serviceReview->save();

        if ($serviceReview->provider_reply) {
            NotificationService::create(
                (int) $serviceReview->buyer_user_id,
                'Provider replied to your review',
                'A provider replied to your review.',
                'review_reply',
                ['review_id' => $serviceReview->id]
            );
        }

        $serviceReview->load([
            'service:id,name,provider_user_id',
            'buyer:id,full_name',
            'buyer.buyerProfile:user_id,photo_path',
        ]);

        return response()->json(['data' => ['review' => $serviceReview]]);
    }
}

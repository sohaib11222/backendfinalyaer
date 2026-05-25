<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Support\Notifications\NotificationService;
use Illuminate\Http\Request;

class ProviderVerificationsController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');

        $query = ProviderProfile::query()
            ->with(['user', 'verificationDocuments'])
            ->orderByDesc('verification_requested_at');

        if ($status) {
            $query->where('verification_status', $status);
        }

        return response()->json([
            'data' => $query->paginate(20),
        ]);
    }

    public function show(ProviderProfile $providerProfile)
    {
        return response()->json([
            'data' => $providerProfile->load(['user', 'verificationDocuments']),
        ]);
    }

    public function approve(Request $request, ProviderProfile $providerProfile)
    {
        $providerProfile->verification_status = 'approved';
        $providerProfile->verification_reviewed_at = now();
        $providerProfile->verification_review_notes = $request->input('notes');
        $providerProfile->save();

        $user = $providerProfile->user;
        if ($user) {
            NotificationService::create(
                (int) $user->id,
                'Provider verification approved',
                'Your provider account has been approved. You can now login.',
                'provider_verification',
                ['status' => 'approved']
            );
        }

        return response()->json(['message' => 'Approved']);
    }

    public function reject(Request $request, ProviderProfile $providerProfile)
    {
        $providerProfile->verification_status = 'rejected';
        $providerProfile->verification_reviewed_at = now();
        $providerProfile->verification_review_notes = $request->input('notes');
        $providerProfile->save();

        $user = $providerProfile->user;
        if ($user) {
            NotificationService::create(
                (int) $user->id,
                'Provider verification rejected',
                'Your provider account verification was rejected. Please contact support.',
                'provider_verification',
                ['status' => 'rejected']
            );
        }

        return response()->json(['message' => 'Rejected']);
    }
}

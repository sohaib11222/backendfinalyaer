<?php

namespace App\Http\Controllers\Api\V1\Chat;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $conversations = ChatConversation::query()
            ->forUser($user->id)
            ->with([
                'buyer:id,full_name,phone,email,role',
                'buyer.buyerProfile:user_id,photo_path',
                'buyer.providerProfile:user_id,store_name,avatar_path,banner_path,store_location,store_phone,store_email',
                'provider:id,full_name,phone,email,role',
                'provider.buyerProfile:user_id,photo_path',
                'provider.providerProfile:user_id,store_name,avatar_path,banner_path,store_location,store_phone,store_email',
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(30);

        return response()->json([
            'data' => $conversations->through(function (ChatConversation $c) use ($user) {
                $other = $c->otherParticipantFor($user);
                $otherProviderProfile = $other?->providerProfile;
                $otherBuyerProfile = $other?->buyerProfile;

                return [
                    'id' => $c->id,
                    'buyer_user_id' => $c->buyer_user_id,
                    'provider_user_id' => $c->provider_user_id,
                    'last_message_at' => $c->last_message_at,
                    'last_message_preview' => $c->last_message_preview,
                    'other_user' => $other ? [
                        'id' => $other->id,
                        'full_name' => $other->full_name,
                        'role' => $other->role,
                    ] : null,
                    'store' => $other ? [
                        'id' => $other->id,
                        'store_name' => $otherProviderProfile?->store_name ?? $other->full_name,
                        'store_location' => $otherProviderProfile?->store_location,
                        'store_phone' => $otherProviderProfile?->store_phone ?? $other->phone,
                        'store_email' => $otherProviderProfile?->store_email ?? $other->email,
                        'avatar' => $other->role === 'buyer'
                            ? ($otherBuyerProfile?->photo_path)
                            : ($otherProviderProfile?->avatar_path),
                        'banner' => $otherProviderProfile?->banner_path,
                    ] : null,
                ];
            }),
            'meta' => [
                'current_page' => $conversations->currentPage(),
                'last_page' => $conversations->lastPage(),
                'per_page' => $conversations->perPage(),
                'total' => $conversations->total(),
            ],
        ]);
    }

    public function open(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'provider_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        /** @var User $provider */
        $provider = User::query()->whereKey($validated['provider_user_id'])->firstOrFail();

        if ($provider->role !== 'service_provider') {
            return response()->json(['message' => 'Target user is not a service provider.'], 422);
        }

        if ($user->id === $provider->id) {
            return response()->json(['message' => 'You cannot chat with yourself.'], 422);
        }

        $buyerUserId = $user->role === 'service_provider' ? null : $user->id;

        if ($buyerUserId === null) {
            $validatedBuyer = $request->validate([
                'buyer_user_id' => ['required', 'integer', 'exists:users,id'],
            ]);

            /** @var User $buyer */
            $buyer = User::query()->whereKey($validatedBuyer['buyer_user_id'])->firstOrFail();
            if ($buyer->role !== 'buyer') {
                return response()->json(['message' => 'Target buyer_user_id must be a buyer.'], 422);
            }
            $buyerUserId = $buyer->id;
        }

        $conversation = DB::transaction(function () use ($buyerUserId, $provider) {
            return ChatConversation::query()->firstOrCreate(
                ['buyer_user_id' => $buyerUserId, 'provider_user_id' => $provider->id],
                ['last_message_at' => null, 'last_message_preview' => null]
            );
        });

        $conversation->load([
            'buyer:id,full_name,phone,email,role',
            'buyer.buyerProfile:user_id,photo_path',
            'buyer.providerProfile:user_id,store_name,avatar_path,banner_path,store_location,store_phone,store_email',
            'provider:id,full_name,phone,email,role',
            'provider.buyerProfile:user_id,photo_path',
            'provider.providerProfile:user_id,store_name,avatar_path,banner_path,store_location,store_phone,store_email',
        ]);

        return response()->json([
            'data' => [
                'id' => $conversation->id,
                'buyer_user_id' => $conversation->buyer_user_id,
                'provider_user_id' => $conversation->provider_user_id,
                'last_message_at' => $conversation->last_message_at,
                'last_message_preview' => $conversation->last_message_preview,
            ],
        ]);
    }

    public function markRead(ChatConversation $conversation, Request $request)
    {
        $user = $request->user();
        if ($conversation->buyer_user_id !== $user->id && $conversation->provider_user_id !== $user->id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        // Placeholder for unread tracking when needed.
        return response()->json(['message' => 'ok']);
    }
}

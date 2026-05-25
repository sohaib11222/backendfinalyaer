<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BuyerProfile;
use App\Models\ProviderProfile;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();
        $user->load(['buyerProfile', 'providerProfile']);

        return response()->json([
            'data' => [
                'id' => $user->id,
                'role' => $user->role,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'buyer_profile' => $user->buyerProfile,
                'provider_profile' => $user->providerProfile,
            ],
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $commonRules = [
            'full_name' => ['sometimes', 'string', 'max:255'],
        ];

        if ($user->role === 'buyer') {
            $data = $request->validate($commonRules + [
                'username' => ['sometimes', 'string', 'max:255'],
                'country' => ['sometimes', 'nullable', 'string', 'max:100'],
                'state' => ['sometimes', 'nullable', 'string', 'max:100'],
                'photo' => ['nullable', 'file', 'image', 'max:8192'],
            ]);

            if (array_key_exists('full_name', $data)) {
                $user->full_name = $data['full_name'];
                $user->save();
            }

            $profile = $user->buyerProfile ?: BuyerProfile::query()->create(['user_id' => $user->id]);

            if (array_key_exists('username', $data)) {
                $profile->username = $data['username'];
            }

            foreach (['country', 'state'] as $k) {
                if (array_key_exists($k, $data)) {
                    $profile->{$k} = $data[$k];
                }
            }

            if ($request->hasFile('photo')) {
                $stored = $request->file('photo')->store('profiles/buyers', 'public');
                $profile->photo_path = asset('storage/' . ltrim($stored, '/'));
            }

            $profile->save();

            return response()->json([
                'data' => [
                    'user' => $user->fresh(),
                    'buyer_profile' => $profile->fresh(),
                ],
            ]);
        }

        if ($user->role === 'service_provider') {
            $data = $request->validate($commonRules + [
                'store_name' => ['sometimes', 'string', 'max:255'],
                'store_email' => ['sometimes', 'nullable', 'email', 'max:255'],
                'store_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
                'store_location' => ['sometimes', 'nullable', 'string', 'max:255'],
                'avatar' => ['nullable', 'file', 'image', 'max:8192'],
                'banner' => ['nullable', 'file', 'image', 'max:8192'],
            ]);

            if (array_key_exists('full_name', $data)) {
                $user->full_name = $data['full_name'];
                $user->save();
            }

            $profile = $user->providerProfile ?: ProviderProfile::query()->create(['user_id' => $user->id]);

            foreach (['store_name', 'store_email', 'store_phone', 'store_location'] as $k) {
                if (array_key_exists($k, $data)) {
                    $profile->{$k} = $data[$k];
                }
            }

            if ($request->hasFile('avatar')) {
                $stored = $request->file('avatar')->store('profiles/providers/avatar', 'public');
                $profile->avatar_path = asset('storage/' . ltrim($stored, '/'));
            }

            if ($request->hasFile('banner')) {
                $stored = $request->file('banner')->store('profiles/providers/banner', 'public');
                $profile->banner_path = asset('storage/' . ltrim($stored, '/'));
            }

            $profile->save();

            return response()->json([
                'data' => [
                    'user' => $user->fresh(),
                    'provider_profile' => $profile->fresh(),
                ],
            ]);
        }

        return response()->json(['message' => 'Unsupported role.'], 422);
    }
}

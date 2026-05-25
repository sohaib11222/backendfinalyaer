<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Support\Notifications\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProviderAuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'store_name' => ['required', 'string', 'max:255'],
            'store_email' => ['nullable', 'email', 'max:255'],
            'store_phone' => ['required', 'string', 'max:20'],
            'store_location' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
            'referral_code' => ['nullable', 'string', 'max:100'],
            'categories' => ['nullable', 'array'],
            'social_links' => ['nullable', 'array'],
            'email' => ['nullable', 'email', 'max:255'],
            'avatar' => ['nullable', 'file', 'image', 'max:8192'],
            'banner' => ['nullable', 'file', 'image', 'max:8192'],
            'experience_documents' => ['required', 'array', 'min:1'],
            'experience_documents.*' => ['required', 'file', 'max:10240'],
        ]);

        $emailForUser = $data['store_email'] ?? ($data['email'] ?? null);
        if (!$emailForUser) {
            return response()->json(['message' => 'Email is required.'], 422);
        }

        if (User::where('email', $emailForUser)->exists()) {
            return response()->json(['message' => 'Email already exists.'], 422);
        }

        $user = User::create([
            'name' => $data['store_name'],
            'full_name' => $data['full_name'],
            'email' => $emailForUser,
            'phone' => $data['store_phone'],
            'role' => 'service_provider',
            'password' => Hash::make($data['password']),
        ]);

        $avatarPath = null;
        $bannerPath = null;

        if ($request->hasFile('avatar')) {
            $stored = $request->file('avatar')->store('profiles/providers/avatar', 'public');
            $avatarPath = asset('storage/' . ltrim($stored, '/'));
        }

        if ($request->hasFile('banner')) {
            $stored = $request->file('banner')->store('profiles/providers/banner', 'public');
            $bannerPath = asset('storage/' . ltrim($stored, '/'));
        }

        $profile = ProviderProfile::create([
            'user_id' => $user->id,
            'store_name' => $data['store_name'],
            'store_email' => $data['store_email'] ?? null,
            'store_phone' => $data['store_phone'],
            'store_location' => $data['store_location'],
            'referral_code' => $data['referral_code'] ?? null,
            'avatar_path' => $avatarPath,
            'banner_path' => $bannerPath,
            'verification_status' => 'pending',
            'verification_requested_at' => now(),
            'categories' => $data['categories'] ?? null,
            'social_links' => $data['social_links'] ?? null,
        ]);

        $files = $request->file('experience_documents') ?: [];
        foreach ($files as $file) {
            if (!$file) {
                continue;
            }

            $stored = $file->store('provider-verifications/' . $user->id, 'public');

            $profile->verificationDocuments()->create([
                'file_path' => asset('storage/' . ltrim($stored, '/')),
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        $adminIds = User::query()->where('role', 'admin')->pluck('id');
        foreach ($adminIds as $adminId) {
            NotificationService::create(
                (int) $adminId,
                'New provider verification request',
                'A service provider has submitted verification documents.',
                'provider_verification',
                ['provider_user_id' => $user->id]
            );
        }

        return response()->json([
            'message' => 'Registration submitted. Please wait for admin approval before login.',
            'user' => $user->load('providerProfile'),
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        if ($user->role !== 'service_provider') {
            return response()->json(['message' => 'Invalid role.'], 403);
        }

        $profile = $user->providerProfile;
        $status = $profile?->verification_status;
        if ($status && $status !== 'approved') {
            $msg = $status === 'rejected'
                ? 'Your provider account was rejected. Please contact support.'
                : 'Your provider account is pending admin approval.';
            return response()->json(['message' => $msg], 403);
        }

        $token = $user->createToken('service_provider')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->load('providerProfile'),
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        if (!$user || $user->role !== 'service_provider') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json([
            'user' => $user->load('providerProfile'),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}

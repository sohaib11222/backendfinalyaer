<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\BuyerProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class BuyerAuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('buyer_profiles', 'username')],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6'],
            'country' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'referral_code' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::create([
            'name' => $data['username'],
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'role' => 'buyer',
            'password' => Hash::make($data['password']),
        ]);

        BuyerProfile::create([
            'user_id' => $user->id,
            'username' => $data['username'],
            'country' => $data['country'],
            'state' => $data['state'] ?? null,
            'referral_code' => $data['referral_code'] ?? null,
        ]);

        $token = $user->createToken('buyer')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->load('buyerProfile'),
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

        if ($user->role !== 'buyer') {
            return response()->json(['message' => 'Invalid role.'], 403);
        }

        $token = $user->createToken('buyer')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->load('buyerProfile'),
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        if (!$user || $user->role !== 'buyer') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json([
            'user' => $user->load('buyerProfile'),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}

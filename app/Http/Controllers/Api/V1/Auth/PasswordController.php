<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Support\Notifications\NotificationService;

class PasswordController extends Controller
{
    public function forgetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();
        if (!$user) {
            return response()->json(['message' => 'Email not found.'], 422);
        }

        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $data['email']],
            ['token' => Hash::make($otp), 'created_at' => now()]
        );

        try {
            Mail::raw("Your password reset code is: {$otp}", function ($m) use ($data) {
                $m->to($data['email'])->subject('Password Reset Code');
            });
        } catch (\Throwable $e) {
        }

        return response()->json([
            'message' => 'Reset code sent to your email.',
            'data' => ['otp' => $otp],
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['nullable', 'string'],
            'code' => ['nullable', 'string'],
        ]);

        $otp = $data['otp'] ?? $data['code'] ?? null;
        if (!$otp) {
            return response()->json(['message' => 'Verification code is required.'], 422);
        }

        $row = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        if (!$row) {
            return response()->json(['message' => 'No reset request found for this email.'], 422);
        }

        if ($row->created_at && now()->diffInMinutes($row->created_at) > 60) {
            return response()->json(['message' => 'Verification code expired.'], 422);
        }

        if (!Hash::check($otp, $row->token)) {
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        return response()->json(['message' => 'Code verified.']);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['nullable', 'string'],
            'otp' => ['nullable', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $otp = $data['otp'] ?? $data['code'] ?? null;
        if (!$otp) {
            return response()->json(['message' => 'Verification code is required.'], 422);
        }

        $row = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        if (!$row) {
            return response()->json(['message' => 'No reset request found for this email.'], 422);
        }

        if ($row->created_at && now()->diffInMinutes($row->created_at) > 60) {
            return response()->json(['message' => 'Verification code expired.'], 422);
        }

        if (!Hash::check($otp, $row->token)) {
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        $user = User::query()->where('email', $data['email'])->first();
        if (!$user) {
            return response()->json(['message' => 'Email not found.'], 422);
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        if ($user) {
            NotificationService::create(
                (int) $user->id,
                'Password changed',
                'Your password was changed successfully.',
                'password'
            );
        }

        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();

        return response()->json(['message' => 'Password reset successfully.']);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        if (!$user || !Hash::check($data['current_password'], $user->password)) {
            return response()->json(['message' => 'Current password is incorrect.'], 422);
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        if ($user) {
            NotificationService::create(
                (int) $user->id,
                'Password changed',
                'Your password was changed successfully.',
                'password'
            );
        }

        return response()->json(['message' => 'Password updated successfully.']);
    }
}

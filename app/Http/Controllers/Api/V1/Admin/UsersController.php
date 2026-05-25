<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UsersController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->query('role');

        $query = User::query()->with(['buyerProfile', 'providerProfile'])->latest();

        if ($role) {
            $query->where('role', $role);
        }

        return response()->json([
            'data' => $query->paginate(20),
        ]);
    }

    public function show(User $user)
    {
        return response()->json([
            'data' => $user->load(['buyerProfile', 'providerProfile']),
        ]);
    }

    public function delete(User $user)
    {
        $user->delete();

        return response()->json(['message' => 'User deleted.']);
    }
}

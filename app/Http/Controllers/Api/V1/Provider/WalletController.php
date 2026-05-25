<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        $wallet = Wallet::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0, 'holding_balance' => 0, 'currency' => 'PKR']
        );

        $entries = $wallet->entries()->latest()->paginate(50);

        return response()->json([
            'data' => [
                'wallet' => $wallet,
                'entries' => $entries,
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletEntry;
use App\Models\WithdrawalRequest;
use App\Support\Notifications\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WithdrawalsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $items = WithdrawalRequest::query()
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(50);

        return response()->json(['data' => $items]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_code' => ['nullable', 'string', 'max:50'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'account_name' => ['nullable', 'string', 'max:255'],
        ]);

        return DB::transaction(function () use ($user, $data) {
            $wallet = Wallet::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['balance' => 0, 'holding_balance' => 0, 'currency' => 'PKR']
            );

            if ((float) $wallet->balance < (float) $data['amount']) {
                return response()->json(['message' => 'Insufficient wallet balance.'], 422);
            }

            $withdrawal = WithdrawalRequest::create([
                'user_id' => $user->id,
                'amount' => $data['amount'],
                'currency' => $wallet->currency ?? 'PKR',
                'status' => 'pending',
                'bank_name' => $data['bank_name'] ?? null,
                'bank_code' => $data['bank_code'] ?? null,
                'account_number' => $data['account_number'] ?? null,
                'account_name' => $data['account_name'] ?? null,
                'meta' => ['requested_amount' => (float) $data['amount']],
            ]);

            $wallet->balance = (float) $wallet->balance - (float) $data['amount'];
            $wallet->holding_balance = (float) $wallet->holding_balance + (float) $data['amount'];
            $wallet->save();

            WalletEntry::create([
                'wallet_id' => $wallet->id,
                'type' => 'debit',
                'bucket' => 'available',
                'amount' => (float) $data['amount'],
                'currency' => $wallet->currency ?? 'PKR',
                'reference_type' => 'withdrawal_request',
                'reference_id' => $withdrawal->id,
                'description' => 'Withdrawal requested',
                'meta' => ['status' => 'pending', 'requested_amount' => (float) $data['amount']],
            ]);

            NotificationService::create(
                (int) $user->id,
                'Withdrawal requested',
                'Your withdrawal request has been submitted and is pending approval.',
                'withdrawal',
                ['withdrawal_id' => $withdrawal->id]
            );

            return response()->json([
                'data' => $withdrawal,
                'message' => 'Withdrawal request submitted.',
            ], 201);
        });
    }
}

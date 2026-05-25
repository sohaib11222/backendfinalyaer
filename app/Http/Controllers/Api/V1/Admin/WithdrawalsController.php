<?php

namespace App\Http\Controllers\Api\V1\Admin;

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
        $status = $request->query('status');

        $q = WithdrawalRequest::query()->with(['user:id,full_name,email,phone,role']);

        if ($status) {
            $q->where('status', $status);
        }

        $items = $q->latest()->paginate(50);

        return response()->json(['data' => $items]);
    }

    public function approve(Request $request, WithdrawalRequest $withdrawal)
    {
        $admin = $request->user();

        $data = $request->validate([
            'fee' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($withdrawal->status !== 'pending') {
            return response()->json(['message' => 'Only pending withdrawals can be approved.'], 422);
        }

        return DB::transaction(function () use ($withdrawal, $admin, $data) {
            $wallet = Wallet::query()->firstOrCreate(
                ['user_id' => $withdrawal->user_id],
                ['balance' => 0, 'holding_balance' => 0, 'currency' => 'PKR']
            );

            $requestedAmount = (float) ($withdrawal->meta['requested_amount'] ?? $withdrawal->amount);
            $fee = (float) ($data['fee'] ?? 0);

            if ((float) $wallet->holding_balance < $requestedAmount) {
                return response()->json(['message' => 'Insufficient holding balance for approval.'], 422);
            }

            if ((float) $wallet->balance < $fee) {
                return response()->json(['message' => 'Insufficient available balance to apply withdrawal fee.'], 422);
            }

            $wallet->holding_balance = (float) $wallet->holding_balance - $requestedAmount;
            $wallet->balance = (float) $wallet->balance - $fee;
            $wallet->save();

            $withdrawal->status = 'approved';
            $withdrawal->approved_by = $admin->id;
            $withdrawal->approved_at = now();
            $withdrawal->meta = array_merge($withdrawal->meta ?? [], [
                'requested_amount' => $requestedAmount,
                'fee' => $fee,
                'total' => $requestedAmount + $fee,
            ]);
            $withdrawal->save();

            WalletEntry::create([
                'wallet_id' => $wallet->id,
                'type' => 'debit',
                'bucket' => 'holding',
                'amount' => $requestedAmount,
                'currency' => $withdrawal->currency,
                'reference_type' => 'withdrawal_request',
                'reference_id' => $withdrawal->id,
                'description' => 'Withdrawal approved',
                'meta' => ['status' => 'approved', 'requested_amount' => $requestedAmount, 'fee' => $fee],
            ]);

            if ($fee > 0) {
                WalletEntry::create([
                    'wallet_id' => $wallet->id,
                    'type' => 'debit',
                    'bucket' => 'available',
                    'amount' => $fee,
                    'currency' => $withdrawal->currency,
                    'reference_type' => 'withdrawal_request',
                    'reference_id' => $withdrawal->id,
                    'description' => 'Withdrawal fee charged',
                    'meta' => ['status' => 'approved', 'fee' => $fee],
                ]);
            }

            NotificationService::create(
                (int) $withdrawal->user_id,
                'Withdrawal approved',
                'Your withdrawal request has been approved.',
                'withdrawal',
                ['withdrawal_id' => $withdrawal->id, 'fee' => $fee]
            );

            return response()->json(['data' => $withdrawal]);
        });
    }

    public function reject(Request $request, WithdrawalRequest $withdrawal)
    {
        $admin = $request->user();

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($withdrawal->status !== 'pending') {
            return response()->json(['message' => 'Only pending withdrawals can be rejected.'], 422);
        }

        return DB::transaction(function () use ($withdrawal, $admin, $data) {
            $wallet = Wallet::query()->firstOrCreate(
                ['user_id' => $withdrawal->user_id],
                ['balance' => 0, 'holding_balance' => 0, 'currency' => 'PKR']
            );
            $requestedAmount = (float) ($withdrawal->meta['requested_amount'] ?? $withdrawal->amount);

            if ((float) $wallet->holding_balance < $requestedAmount) {
                return response()->json(['message' => 'Insufficient holding balance for rejection.'], 422);
            }

            $wallet->holding_balance = (float) $wallet->holding_balance - $requestedAmount;
            $wallet->balance = (float) $wallet->balance + $requestedAmount;
            $wallet->save();

            $withdrawal->status = 'rejected';
            $withdrawal->approved_by = $admin->id;
            $withdrawal->rejected_at = now();
            $withdrawal->rejection_reason = $data['reason'] ?? null;
            $withdrawal->save();

            WalletEntry::create([
                'wallet_id' => $wallet->id,
                'type' => 'credit',
                'bucket' => 'available',
                'amount' => $requestedAmount,
                'currency' => $withdrawal->currency,
                'reference_type' => 'withdrawal_request',
                'reference_id' => $withdrawal->id,
                'description' => 'Withdrawal rejected (refunded)',
                'meta' => [
                    'status' => 'rejected',
                    'reason' => $data['reason'] ?? null,
                    'requested_amount' => $requestedAmount,
                ],
            ]);

            NotificationService::create(
                (int) $withdrawal->user_id,
                'Withdrawal rejected',
                'Your withdrawal request has been rejected.',
                'withdrawal',
                ['withdrawal_id' => $withdrawal->id, 'reason' => $data['reason'] ?? null]
            );

            return response()->json(['data' => $withdrawal]);
        });
    }
}

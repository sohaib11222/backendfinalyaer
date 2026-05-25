<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Models\WalletEntry;
use App\Support\Notifications\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $status = $request->query('status');

        $q = Appointment::query()
            ->where('provider_user_id', $user->id)
            ->with([
                'service:id,name,price_from,discount_price,provider_user_id',
                'slot:id,day_of_week,start_time,end_time',
                'buyer:id,full_name,email,phone,role',
                'transaction:id,appointment_id,amount,currency,status,created_at',
                'review:id,appointment_id,rating',
            ])
            ->latest();

        if ($status) {
            $q->where('status', $status);
        }

        $appointments = $q->paginate(20);

        return response()->json(['data' => $appointments]);
    }

    public function accept(Request $request, Appointment $appointment)
    {
        $user = $request->user();

        if ($appointment->provider_user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($appointment->status !== 'pending') {
            return response()->json(['message' => 'Only pending appointments can be accepted.'], 422);
        }

        return DB::transaction(function () use ($appointment, $user) {
            $appointment->status = 'accepted';
            $appointment->save();

            NotificationService::create(
                (int) $appointment->buyer_user_id,
                'Appointment accepted',
                'Your appointment has been accepted by the provider.',
                'appointment',
                ['appointment_id' => $appointment->id]
            );

            $txn = Transaction::query()->where('appointment_id', $appointment->id)->first();
            if ($txn) {
                $wallet = Wallet::query()->firstOrCreate(
                    ['user_id' => $user->id],
                    ['balance' => 0, 'holding_balance' => 0, 'currency' => 'PKR']
                );

                $wallet->balance = (float) $wallet->balance + (float) $txn->amount;
                $wallet->save();

                WalletEntry::create([
                    'wallet_id' => $wallet->id,
                    'type' => 'credit',
                    'bucket' => 'available',
                    'amount' => $txn->amount,
                    'currency' => $txn->currency,
                    'reference_type' => 'transaction',
                    'reference_id' => $txn->id,
                    'description' => 'Appointment payment credited',
                    'meta' => ['appointment_id' => $appointment->id],
                ]);
            }

            $appointment->load([
                'service:id,name,price_from,discount_price,provider_user_id',
                'slot:id,day_of_week,start_time,end_time',
                'buyer:id,full_name,email,phone,role',
                'transaction:id,appointment_id,amount,currency,status,created_at',
                'review:id,appointment_id,rating',
            ]);

            return response()->json(['data' => $appointment]);
        });
    }

    public function reject(Request $request, Appointment $appointment)
    {
        $user = $request->user();

        if ($appointment->provider_user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($appointment->status !== 'pending') {
            return response()->json(['message' => 'Only pending appointments can be rejected.'], 422);
        }

        $appointment->status = 'rejected';
        $appointment->save();

        NotificationService::create(
            (int) $appointment->buyer_user_id,
            'Appointment rejected',
            'Your appointment has been rejected by the provider.',
            'appointment',
            ['appointment_id' => $appointment->id]
        );

        return response()->json(['data' => $appointment]);
    }
}

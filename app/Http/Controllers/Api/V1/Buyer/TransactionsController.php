<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $txns = Transaction::query()
            ->where('buyer_user_id', $user->id)
            ->with([
                'appointment:id,service_id,scheduled_start,scheduled_end,status',
                'appointment.service:id,name,provider_user_id',
            ])
            ->latest()
            ->paginate(20);

        return response()->json(['data' => $txns]);
    }
}

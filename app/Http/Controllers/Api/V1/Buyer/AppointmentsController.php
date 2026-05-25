<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\ServiceAvailabilitySlot;
use App\Models\Transaction;
use App\Support\Notifications\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AppointmentsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $status = $request->query('status');

        $q = Appointment::query()
            ->where('buyer_user_id', $user->id)
            ->with([
                'service:id,name,price_from,discount_price,provider_user_id',
                'provider:id,full_name,email,phone,role',
                'provider.providerProfile:user_id,store_name,store_location,avatar_path',
                'slot:id,day_of_week,start_time,end_time',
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

    public function checkout(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'slot_id' => ['required', 'integer', 'exists:service_availability_slots,id'],
            'booking_name' => ['nullable', 'string', 'max:255'],
            'booking_phone' => ['nullable', 'string', 'max:50'],
            'booking_address' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $service = Service::query()->where('id', $data['service_id'])->where('is_active', true)->first();
        if (!$service) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $slot = ServiceAvailabilitySlot::query()
            ->where('id', $data['slot_id'])
            ->where('service_id', $service->id)
            ->where('is_active', true)
            ->first();

        if (!$slot) {
            return response()->json(['message' => 'Invalid slot.'], 422);
        }

        $tz = config('app.timezone');
        $date = Carbon::createFromFormat('Y-m-d', $data['date'], $tz);
        $dayOfWeek = (int) $date->dayOfWeek;

        if ($dayOfWeek !== (int) $slot->day_of_week) {
            return response()->json(['message' => 'Slot is not available for selected date.'], 422);
        }

        try {
            $start = Carbon::parse($data['date'] . ' ' . (string) $slot->start_time, $tz);
            $end = Carbon::parse($data['date'] . ' ' . (string) $slot->end_time, $tz);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Invalid slot time.'], 422);
        }

        if ($end->lessThanOrEqualTo($start)) {
            return response()->json(['message' => 'Invalid slot time.'], 422);
        }

        return DB::transaction(function () use ($service, $slot, $user, $start, $end, $data) {
            $existingCount = Appointment::query()
                ->where('service_id', $service->id)
                ->where('service_availability_slot_id', $slot->id)
                ->where('scheduled_start', $start)
                ->whereIn('status', ['pending', 'accepted', 'completed'])
                ->count();

            if ($existingCount >= (int) ($slot->capacity ?? 1)) {
                return response()->json(['message' => 'Selected slot is fully booked.'], 422);
            }

            $appointment = Appointment::create([
                'service_id' => $service->id,
                'service_availability_slot_id' => $slot->id,
                'buyer_user_id' => $user->id,
                'provider_user_id' => $service->provider_user_id,
                'scheduled_start' => $start,
                'scheduled_end' => $end,
                'status' => 'pending',
                'booking_name' => $data['booking_name'] ?? null,
                'booking_phone' => $data['booking_phone'] ?? null,
                'booking_address' => $data['booking_address'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $amount = (float) ($service->discount_price ?? $service->price_from);

            $transaction = Transaction::create([
                'appointment_id' => $appointment->id,
                'buyer_user_id' => $user->id,
                'provider_user_id' => $service->provider_user_id,
                'amount' => $amount,
                'currency' => 'PKR',
                'status' => 'paid',
                'description' => 'Service booking',
            ]);

            NotificationService::create(
                (int) $user->id,
                'Appointment booked',
                'Your appointment has been booked and is pending provider confirmation.',
                'appointment',
                ['appointment_id' => $appointment->id]
            );

            NotificationService::create(
                (int) $service->provider_user_id,
                'New appointment request',
                'You have a new appointment request.',
                'appointment',
                ['appointment_id' => $appointment->id]
            );

            $appointment->load(['service:id,name,price_from,discount_price,provider_user_id', 'slot:id,day_of_week,start_time,end_time']);

            return response()->json([
                'data' => [
                    'appointment' => $appointment,
                    'transaction' => $transaction,
                ],
            ], 201);
        });
    }
}

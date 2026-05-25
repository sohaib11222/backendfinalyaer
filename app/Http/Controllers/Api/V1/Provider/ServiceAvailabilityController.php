<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceAvailabilitySlot;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ServiceAvailabilityController extends Controller
{
    public function index(Request $request, Service $service)
    {
        $user = $request->user();

        if ($service->provider_user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $slots = ServiceAvailabilitySlot::query()
            ->where('service_id', $service->id)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return response()->json(['data' => $slots]);
    }

    public function store(Request $request, Service $service)
    {
        $user = $request->user();

        if ($service->provider_user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'slots' => ['required', 'array', 'min:1', 'max:200'],
            'slots.*.day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'slots.*.start_time' => ['required', 'string', 'max:8'],
            'slots.*.end_time' => ['required', 'string', 'max:8'],
            'slots.*.capacity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'slots.*.is_active' => ['nullable', 'boolean'],
        ]);

        foreach (($data['slots'] ?? []) as $idx => $s) {
            try {
                $start = Carbon::parse('1970-01-01 ' . (string) $s['start_time']);
                $end = Carbon::parse('1970-01-01 ' . (string) $s['end_time']);
                if ($end->lessThanOrEqualTo($start)) {
                    return response()->json([
                        'message' => "Invalid slot time for slots.$idx. end_time must be after start_time.",
                    ], 422);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => "Invalid time format for slots.$idx. Use HH:MM.",
                ], 422);
            }
        }

        return DB::transaction(function () use ($service, $data) {
            ServiceAvailabilitySlot::query()->where('service_id', $service->id)->delete();

            $created = [];
            foreach (($data['slots'] ?? []) as $s) {
                $created[] = ServiceAvailabilitySlot::create([
                    'service_id' => $service->id,
                    'day_of_week' => (int) $s['day_of_week'],
                    'start_time' => Carbon::parse('1970-01-01 ' . (string) $s['start_time'])->format('H:i:s'),
                    'end_time' => Carbon::parse('1970-01-01 ' . (string) $s['end_time'])->format('H:i:s'),
                    'capacity' => isset($s['capacity']) ? (int) $s['capacity'] : 1,
                    'is_active' => array_key_exists('is_active', $s) ? (bool) $s['is_active'] : true,
                ]);
            }

            return response()->json(['data' => $created], 201);
        });
    }
}

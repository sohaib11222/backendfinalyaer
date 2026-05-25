<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceAvailabilitySlot;
use Illuminate\Http\Request;

class ServiceAvailabilityController extends Controller
{
    public function index(Request $request, Service $service)
    {
        if (!$service->is_active) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $slots = ServiceAvailabilitySlot::query()
            ->where('service_id', $service->id)
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return response()->json(['data' => $slots]);
    }
}

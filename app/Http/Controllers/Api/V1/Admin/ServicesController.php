<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class ServicesController extends Controller
{
    public function index(Request $request)
    {
        $query = Service::query()->with(['category', 'provider'])->latest();

        if ($request->filled('category_id')) {
            $query->where('service_category_id', $request->query('category_id'));
        }

        if ($request->filled('provider_user_id')) {
            $query->where('provider_user_id', $request->query('provider_user_id'));
        }

        return response()->json(['data' => $query->paginate(20)]);
    }

    public function show(Service $service)
    {
        $service->load(['category', 'provider', 'media', 'subServices']);

        return response()->json(['data' => $service]);
    }

    public function update(Request $request, Service $service)
    {
        $data = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $service->fill($data);
        $service->save();

        return response()->json(['data' => $service]);
    }

    public function destroy(Service $service)
    {
        $service->delete();

        return response()->json(['message' => 'Service deleted.']);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceMedia;
use App\Models\ServiceSubService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ServicesController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $services = Service::query()
            ->where('provider_user_id', $user->id)
            ->with(['category:id,title,slug', 'media:id,service_id,type,path,sort_order', 'subServices:id,service_id,name,price_from,sort_order'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => $services,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('service_categories', 'id')],
            'short_description' => ['nullable', 'string', 'max:500'],
            'full_description' => ['nullable', 'string'],
            'price_from' => ['required', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0'],
            'price_to' => ['nullable', 'numeric', 'min:0'],

            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-m4v', 'max:1048576'],
            'images' => ['required', 'array', 'min:3', 'max:6'],
            'images.*' => ['required', 'file', 'image', 'max:8192'],

            'sub_services' => ['nullable', 'array', 'max:20'],
            'sub_services.*.name' => ['required_with:sub_services', 'string', 'max:255'],
            'sub_services.*.price_from' => ['nullable', 'numeric', 'min:0'],
        ]);

        return DB::transaction(function () use ($data, $request, $user) {
            $slug = Str::slug($data['name']);

            $service = Service::create([
                'provider_user_id' => $user->id,
                'service_category_id' => $data['category_id'],
                'name' => $data['name'],
                'slug' => $slug,
                'short_description' => $data['short_description'] ?? null,
                'full_description' => $data['full_description'] ?? null,
                'price_from' => $data['price_from'],
                'price_to' => $data['price_to'] ?? null,
                'discount_price' => $data['discount_price'] ?? null,
                'is_active' => true,
            ]);

            if ($request->hasFile('video')) {
                $path = $request->file('video')->store("services/{$service->id}/video", 'public');
                $service->video_path = Storage::disk('public')->url($path);
                $service->save();
            }

            $images = $request->file('images', []);
            foreach ($images as $idx => $img) {
                $path = $img->store("services/{$service->id}/images", 'public');
                ServiceMedia::create([
                    'service_id' => $service->id,
                    'type' => 'image',
                    'path' => Storage::disk('public')->url($path),
                    'sort_order' => $idx,
                ]);
            }

            $subs = $data['sub_services'] ?? [];
            $sort = 0;
            foreach ($subs as $sub) {
                $name = trim((string) ($sub['name'] ?? ''));
                if ($name === '') continue;

                ServiceSubService::create([
                    'service_id' => $service->id,
                    'name' => $name,
                    'price_from' => $sub['price_from'] ?? null,
                    'sort_order' => $sort++,
                ]);
            }

            $service->load(['category', 'media', 'subServices']);

            return response()->json(['data' => $service], 201);
        });
    }

    public function show(Request $request, Service $service)
    {
        $user = $request->user();

        if ($service->provider_user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $service->load(['category', 'media', 'subServices']);

        return response()->json(['data' => $service]);
    }

    public function update(Request $request, Service $service)
    {
        $user = $request->user();

        if ($service->provider_user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'category_id' => ['sometimes', 'integer', Rule::exists('service_categories', 'id')],
            'short_description' => ['nullable', 'string', 'max:500'],
            'full_description' => ['nullable', 'string'],
            'price_from' => ['sometimes', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0'],
            'price_to' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],

            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-m4v', 'max:1048576'],
            'images' => ['nullable', 'array', 'max:6'],
            'images.*' => ['file', 'image', 'max:8192'],

            'sub_services' => ['nullable', 'array', 'max:20'],
            'sub_services.*.name' => ['required_with:sub_services', 'string', 'max:255'],
            'sub_services.*.price_from' => ['nullable', 'numeric', 'min:0'],
        ]);

        return DB::transaction(function () use ($data, $request, $service) {
            if (array_key_exists('name', $data)) {
                $service->name = $data['name'];
                $service->slug = Str::slug($data['name']);
            }
            if (array_key_exists('category_id', $data)) {
                $service->service_category_id = $data['category_id'];
            }
            foreach (['short_description', 'full_description', 'price_from', 'price_to', 'discount_price', 'is_active'] as $k) {
                if (array_key_exists($k, $data)) {
                    $service->{$k} = $data[$k];
                }
            }
            $service->save();

            if ($request->hasFile('video')) {
                $path = $request->file('video')->store("services/{$service->id}/video", 'public');
                $service->video_path = Storage::disk('public')->url($path);
                $service->save();
            }

            $images = $request->file('images', []);
            if (!empty($images)) {
                foreach ($images as $idx => $img) {
                    $path = $img->store("services/{$service->id}/images", 'public');
                    ServiceMedia::create([
                        'service_id' => $service->id,
                        'type' => 'image',
                        'path' => Storage::disk('public')->url($path),
                        'sort_order' => $service->media()->count() + $idx,
                    ]);
                }
            }

            if (array_key_exists('sub_services', $data)) {
                $service->subServices()->delete();
                $sort = 0;
                foreach (($data['sub_services'] ?? []) as $sub) {
                    $name = trim((string) ($sub['name'] ?? ''));
                    if ($name === '') continue;
                    ServiceSubService::create([
                        'service_id' => $service->id,
                        'name' => $name,
                        'price_from' => $sub['price_from'] ?? null,
                        'sort_order' => $sort++,
                    ]);
                }
            }

            $service->load(['category', 'media', 'subServices']);

            return response()->json(['data' => $service]);
        });
    }

    public function destroy(Request $request, Service $service)
    {
        $user = $request->user();

        if ($service->provider_user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $service->delete();

        return response()->json(['message' => 'Service deleted.']);
    }
}

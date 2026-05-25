<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ServiceCategoriesController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $query = ServiceCategory::query()->latest();

        if ($q !== '') {
            $query->where('title', 'like', "%{$q}%");
        }

        return response()->json(['data' => $query->paginate(20)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('service_categories', 'slug')],
            'description' => ['nullable', 'string'],
            'image_path' => ['nullable', 'string', 'max:2048'],
            'icon' => ['nullable', 'file', 'image', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $slug = $data['slug'] ?? Str::slug($data['title']);

        $imagePath = $data['image_path'] ?? null;
        if ($request->hasFile('icon')) {
            $imagePath = $request->file('icon')->store('service-categories', 'public');
        }

        $cat = ServiceCategory::create([
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'image_path' => $imagePath,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json(['data' => $cat], 201);
    }

    public function show(ServiceCategory $serviceCategory)
    {
        return response()->json(['data' => $serviceCategory]);
    }

    public function update(Request $request, ServiceCategory $serviceCategory)
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', Rule::unique('service_categories', 'slug')->ignore($serviceCategory->id)],
            'description' => ['nullable', 'string'],
            'image_path' => ['nullable', 'string', 'max:2048'],
            'icon' => ['nullable', 'file', 'image', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('icon')) {
            if ($serviceCategory->image_path) {
                Storage::disk('public')->delete($serviceCategory->image_path);
            }
            $data['image_path'] = $request->file('icon')->store('service-categories', 'public');
        }

        $serviceCategory->fill($data);
        $serviceCategory->save();

        return response()->json(['data' => $serviceCategory]);
    }

    public function destroy(ServiceCategory $serviceCategory)
    {
        $serviceCategory->delete();

        return response()->json(['message' => 'Category deleted.']);
    }
}

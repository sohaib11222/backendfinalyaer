<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;

class ServiceCategoriesController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $query = ServiceCategory::query()->where('is_active', true)->orderBy('title');

        if ($q !== '') {
            $query->where('title', 'like', "%{$q}%");
        }

        $items = $query->get();

        return response()->json([
            'data' => $items->map(function (ServiceCategory $c) {
                return [
                    'id' => $c->id,
                    'title' => $c->title,
                    'description' => $c->description,
                    'image' => $c->image_path,
                    'slug' => $c->slug,
                ];
            }),
        ]);
    }
}

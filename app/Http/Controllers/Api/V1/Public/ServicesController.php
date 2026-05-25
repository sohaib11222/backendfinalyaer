<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceReview;
use Illuminate\Http\Request;

class ServicesController extends Controller
{
    public function index(Request $request)
    {
        $categoryId = $request->query('category_id');
        $q = trim((string) $request->query('q', ''));

        $query = Service::query()
            ->where('is_active', true)
            ->with([
                'category:id,title,slug',
                'provider:id,full_name,email,phone,role',
                'provider.providerProfile:user_id,store_name,store_location,store_phone,store_email,avatar_path,banner_path',
                'media:id,service_id,type,path,sort_order',
            ])
            ->latest();

        if ($categoryId) {
            $query->where('service_category_id', $categoryId);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('short_description', 'like', "%{$q}%")
                    ->orWhere('full_description', 'like', "%{$q}%");
            });
        }

        /** @var \Illuminate\Pagination\LengthAwarePaginator $services */
        $services = $query->paginate(20);

        $providerIds = $services->getCollection()
            ->pluck('provider_user_id')
            ->filter()
            ->unique()
            ->values();

        $avgByProvider = $providerIds->isEmpty()
            ? collect()
            : ServiceReview::query()
                ->selectRaw('provider_user_id, avg(rating) as avg_rating')
                ->whereIn('provider_user_id', $providerIds)
                ->groupBy('provider_user_id')
                ->pluck('avg_rating', 'provider_user_id');

        $data = $services->getCollection()->map(function (Service $s) use ($avgByProvider) {
            return $this->toServiceCard($s, $avgByProvider);
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $services->currentPage(),
                'last_page' => $services->lastPage(),
                'per_page' => $services->perPage(),
                'total' => $services->total(),
            ],
        ]);
    }

    public function show(Service $service)
    {
        if (!$service->is_active) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $service->load([
            'category:id,title,slug',
            'provider:id,full_name,email,phone,role',
            'provider.providerProfile:user_id,store_name,store_location,store_phone,store_email,avatar_path,banner_path',
            'media:id,service_id,type,path,sort_order',
            'subServices:id,service_id,name,price_from,sort_order',
        ]);

        return response()->json([
            'data' => [
                'id' => $service->id,
                'name' => $service->name,
                'price_from' => $service->price_from,
                'price_to' => $service->price_to,
                'discount_price' => $service->discount_price,
                'short_description' => $service->short_description,
                'full_description' => $service->full_description,
                'video' => $service->video_path,
                'category' => $service->category,
                'store' => $this->toStore($service),
                'media' => $service->media
                    ->sortBy('sort_order')
                    ->values()
                    ->map(fn ($m) => ['id' => $m->id, 'type' => $m->type, 'path' => $m->path]),
                'sub_services' => $service->subServices
                    ->sortBy('sort_order')
                    ->values()
                    ->map(fn ($ss) => ['id' => $ss->id, 'name' => $ss->name, 'price_from' => $ss->price_from]),
            ],
        ]);
    }

    public function categoriesWithCounts(Request $request)
    {
        $cats = ServiceCategory::query()->where('is_active', true)->withCount([
            'services' => function ($q) {
                $q->where('is_active', true);
            },
        ])->orderBy('title')->get();

        return response()->json([
            'data' => $cats->map(fn ($c) => [
                'id' => $c->id,
                'title' => $c->title,
                'description' => $c->description,
                'image' => $c->image_path,
                'slug' => $c->slug,
                'listings' => $c->services_count,
            ]),
        ]);
    }

    private function toServiceCard(Service $s, $avgByProvider = null): array
    {
        $store = $this->toStore($s, $avgByProvider);

        return [
            'id' => $s->id,
            'name' => $s->name,
            'category_id' => $s->service_category_id,
            'price_from' => $s->price_from,
            'price_to' => $s->price_to,
            'discount_price' => $s->discount_price,
            'store' => $store,
            'media' => $s->media
                ->sortBy('sort_order')
                ->values()
                ->map(fn ($m) => ['id' => $m->id, 'type' => $m->type, 'path' => $m->path]),
            'short_description' => $s->short_description,
        ];
    }

    private function toStore(Service $s, $avgByProvider = null): array
    {
        $profile = $s->provider?->providerProfile;

        $avg = null;
        if ($s->provider_user_id) {
            if ($avgByProvider) {
                $avg = $avgByProvider->get($s->provider_user_id);
            } else {
                $avg = ServiceReview::query()
                    ->where('provider_user_id', $s->provider_user_id)
                    ->avg('rating');
            }
        }

        return [
            'id' => $s->provider_user_id,
            'store_name' => $profile?->store_name ?? $s->provider?->full_name,
            'store_location' => $profile?->store_location,
            'store_phone' => $profile?->store_phone ?? $s->provider?->phone,
            'store_email' => $profile?->store_email ?? $s->provider?->email,
            'average_rating' => $avg ? round((float) $avg, 1) : 0,
            'avatar' => $profile?->avatar_path,
            'banner' => $profile?->banner_path,
        ];
    }
}

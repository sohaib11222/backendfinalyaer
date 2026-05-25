<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceFavorite;
use App\Models\ServiceReview;
use Illuminate\Http\Request;

class ServiceFavoritesController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $favorites = ServiceFavorite::query()
            ->where('user_id', $user->id)
            ->with([
                'service:id,provider_user_id,service_category_id,name,short_description,price_from,price_to,discount_price,is_active',
                'service.media:id,service_id,type,path,sort_order',
                'service.provider:id,full_name,email,phone,role',
                'service.provider.providerProfile:user_id,store_name,store_location,store_phone,store_email,avatar_path,banner_path',
            ])
            ->latest()
            ->paginate(20);

        /** @var \Illuminate\Pagination\LengthAwarePaginator $favorites */

        $providerIds = $favorites->getCollection()
            ->pluck('service.provider_user_id')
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

        $data = $favorites->getCollection()->map(function (ServiceFavorite $fav) use ($avgByProvider) {
            $s = $fav->service;
            $profile = $s?->provider?->providerProfile;

            $avg = $s?->provider_user_id
                ? $avgByProvider->get($s->provider_user_id)
                : null;

            return [
                'id' => $s?->id,
                'name' => $s?->name,
                'category_id' => $s?->service_category_id,
                'price_from' => $s?->price_from,
                'price_to' => $s?->price_to,
                'discount_price' => $s?->discount_price,
                'store' => [
                    'id' => $s?->provider_user_id,
                    'store_name' => $profile?->store_name ?? $s?->provider?->full_name,
                    'store_location' => $profile?->store_location,
                    'store_phone' => $profile?->store_phone ?? $s?->provider?->phone,
                    'store_email' => $profile?->store_email ?? $s?->provider?->email,
                    'average_rating' => $avg ? round((float) $avg, 1) : 0,
                    'avatar' => $profile?->avatar_path,
                    'banner' => $profile?->banner_path,
                ],
                'media' => $s?->media
                    ?->sortBy('sort_order')
                    ->values()
                    ->map(fn ($m) => ['id' => $m->id, 'type' => $m->type, 'path' => $m->path]),
                'short_description' => $s?->short_description,
                'is_favorited' => true,
                'favorited_at' => $fav->created_at,
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $favorites->currentPage(),
                'last_page' => $favorites->lastPage(),
                'per_page' => $favorites->perPage(),
                'total' => $favorites->total(),
            ],
        ]);
    }

    public function toggle(Service $service, Request $request)
    {
        $user = $request->user();

        if (!$service->is_active) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $existing = ServiceFavorite::query()
            ->where('user_id', $user->id)
            ->where('service_id', $service->id)
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json(['data' => ['service_id' => $service->id, 'is_favorited' => false]]);
        }

        ServiceFavorite::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
        ]);

        return response()->json(['data' => ['service_id' => $service->id, 'is_favorited' => true]], 201);
    }
}

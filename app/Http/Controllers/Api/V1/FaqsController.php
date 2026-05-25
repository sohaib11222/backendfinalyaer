<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;

class FaqsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $audience = 'all';
        if ($user && $user->isBuyer()) {
            $audience = 'buyer';
        } elseif ($user && $user->isServiceProvider()) {
            $audience = 'provider';
        }

        $faqs = Faq::query()
            ->where('is_active', true)
            ->whereIn('audience', ['all', $audience])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $faqs]);
    }
}

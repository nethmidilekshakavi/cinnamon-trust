<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Review;
use Illuminate\Http\JsonResponse;

class ChatbotController extends Controller
{
    /** Public details of approved brands, for the chat assistant. No private data (owner email, phone, address). */
    public function brands(): JsonResponse
    {
        $ratings = Review::query()
            ->selectRaw('brand_id, avg(rating) as average, count(*) as total')
            ->groupBy('brand_id')
            ->get()
            ->keyBy('brand_id');

        $brands = Brand::query()
            ->where('status', 'approved')
            ->where(fn ($q) => $q->whereNull('country')->orWhere('country', 'Sri Lanka'))
            ->withCount(['products as published_products' => fn ($q) => $q->where('is_published', true)])
            ->orderBy('name')
            ->limit(200)
            ->get()
            ->map(fn (Brand $b) => [
                'name' => $b->name,
                'slug' => $b->slug,
                'district' => $b->district,
                'country' => 'Sri Lanka',
                'category' => $b->category,
                'brand_type' => $b->brand_type,
                'tagline' => $b->tagline,
                'year_established' => $b->year_established,
                'certifications' => $b->certifications ?? [],
                'target_markets' => $b->target_markets ?? [],
                'rating' => [
                    'average' => round((float) ($ratings[$b->id]->average ?? 0), 1),
                    'count' => (int) ($ratings[$b->id]->total ?? 0),
                ],
                'products' => (int) $b->published_products,
            ]);

        return response()->json($brands);
    }
}
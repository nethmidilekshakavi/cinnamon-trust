<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MarketController extends Controller
{
    private const SORTS = ['newest', 'price_asc', 'price_desc'];

    private const BRAND_COLUMNS = 'brand:id,name,slug,logo_path,district,country';

    public function index(Request $request): Response
    {
        $filters = [
            'q' => $this->text($request, 'q'),
            'category' => $this->text($request, 'category'),
            'quality' => $this->text($request, 'quality'),
            'grade' => $this->text($request, 'grade'),
            'district' => $this->text($request, 'district'),
            'organic' => $request->boolean('organic'),
            'min_price' => $this->number($request, 'min_price'),
            'max_price' => $this->number($request, 'max_price'),
            'sort' => in_array($this->text($request, 'sort'), self::SORTS, true)
                ? $this->text($request, 'sort')
                : 'newest',
        ];

        $query = Product::query()
            ->published()
            ->with([self::BRAND_COLUMNS, 'category:id,name,slug'])
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $like = '%'.$filters['q'].'%';
                $query->where(fn ($w) => $w
                    ->where('name', 'like', $like)
                    ->orWhere('ingredients', 'like', $like)
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $like)));
            })
            ->when($filters['category'] !== '', fn ($query) => $query->whereHas(
                'category', fn ($c) => $c->where('slug', $filters['category'])
            ))
            ->when(in_array($filters['quality'], Product::QUALITY_LEVELS, true),
                fn ($query) => $query->where('quality_level', $filters['quality']))
            ->when(in_array($filters['grade'], Product::GRADES, true),
                fn ($query) => $query->where('grade', $filters['grade']))
            ->when(in_array($filters['district'], Brand::DISTRICTS, true),
                fn ($query) => $query->whereHas('brand', fn ($b) => $b->where('district', $filters['district'])))
            ->when($filters['organic'], fn ($query) => $query->where('is_organic', true))
            ->when($filters['min_price'] !== '', fn ($query) => $query->whereRaw(\App\Models\Product::effectivePriceSql().' >= CAST(? AS REAL)', [(float) $filters['min_price']]))
            ->when($filters['max_price'] !== '', fn ($query) => $query->whereRaw(\App\Models\Product::effectivePriceSql().' <= CAST(? AS REAL)', [(float) $filters['max_price']]));

        match ($filters['sort']) {
            'price_asc' => $query->orderByRaw(\App\Models\Product::effectivePriceSql().' asc')->orderByDesc('id'),
            'price_desc' => $query->orderByRaw(\App\Models\Product::effectivePriceSql().' desc')->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };

        return Inertia::render('Market/Index', [
            'products' => $query->paginate(12)->withQueryString(),
            'filters' => $filters,
            'options' => [
                'categories' => Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'slug', 'image_path']),
                'qualityLevels' => Product::QUALITY_LEVELS,
                'grades' => Product::GRADES,
                'districts' => Brand::DISTRICTS,
            ],
        ]);
    }

    public function show(Request $request, Product $product): Response
    {
        $isOwner = $request->user()?->brand?->id === $product->brand_id;

        abort_unless($product->is_published || $isOwner, 404);

        $product->load(['brand:id,name,slug,logo_path,district,country,description', 'category:id,name,slug']);

        $more = Product::query()
            ->published()
            ->where('brand_id', $product->brand_id)
            ->where('id', '!=', $product->id)
            ->with([self::BRAND_COLUMNS, 'category:id,name,slug'])
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        return Inertia::render('Market/Show', [
            'product' => $product,
            'passport' => $this->passport($product),
            'isExpired' => $product->isExpired(),
            'isOwner' => $isOwner,
            'rating' => [
                'average' => round((float) \App\Models\Review::where('brand_id', $product->brand_id)->avg('rating'), 1),
                'count' => \App\Models\Review::where('brand_id', $product->brand_id)->count(),
            ],
            'reviews' => \App\Models\Review::where('brand_id', $product->brand_id)->with('buyer:id,name')->latest()->take(5)->get(['id', 'user_id', 'rating', 'comment', 'created_at']),
            'canOrder' => $product->is_published && $product->stock > 0 && ! $product->isExpired() && ! $isOwner,
            'more' => $more,
        ]);
    }

    public function brand(Brand $brand): Response
    {
        abort_unless($brand->status === 'approved', 404);

        $products = $brand->products()
            ->published()
            ->with([self::BRAND_COLUMNS, 'category:id,name,slug'])
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Market/Brand', [
            'brand' => $brand->only(['id', 'name', 'slug', 'description', 'district', 'country', 'website']),
            'products' => $products,
        ]);
    }

    private function passport(Product $product): ?array
    {
        if (! $product->batch_code) {
            return null;
        }

        $batch = \App\Models\Batch::where('code', $product->batch_code)->first();

        if (! $batch) {
            return null;
        }

        // same public fields as the verify page: no grower name, phone or notes
        return [
            'code' => $batch->code,
            'plot' => $batch->plot,
            'weight_kg' => $batch->weight_kg,
            'harvest_date' => $batch->harvest_date?->toDateString(),
            'drying_days' => $batch->drying_days,
            'grade' => $batch->grade,
            'source' => $batch->source,
            'flags' => $batch->flags ?? [],
        ];
    }

    private function text(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }

    private function number(Request $request, string $key): float|string
    {
        $value = $request->query($key);

        return is_numeric($value) ? (float) $value : '';
    }
}
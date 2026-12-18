<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasUniqueSlug;

    public const QUALITY_LEVELS = ['high', 'medium', 'low'];
    public const GRADES = ['Alba', 'C5', 'C4', 'H1'];
    public const GROWING_METHODS = ['organic', 'compost', 'inorganic'];
    public const UNITS = ['g', 'ml'];

    protected $appends = ['image_url', 'effective_price', 'on_offer'];

    // the batch passport (if the seller entered a batch code that exists)
    protected $with = ['passport:code,status,grade,flags'];

    protected $fillable = [
        'brand_id', 'category_id', 'name', 'slug', 'description',
        'quality_level', 'grade', 'ingredients', 'net_quantity', 'unit',
        'production_date', 'expiry_date', 'batch_code', 'quality_notes', 'is_organic',
        'growing_method', 'price', 'stock', 'image_path', 'is_published', 'discount_percent', 'offer_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'production_date' => 'date:Y-m-d',
            'expiry_date' => 'date:Y-m-d',
            'price' => 'decimal:2',
            'offer_ends_at' => 'date:Y-m-d',
            'is_organic' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /** SQL for the price a buyer pays today (offer price while an offer is active), used for filters and sorting */
    public static function effectivePriceSql(): string
    {
        $today = now()->format('Y-m-d');

        return "(CASE WHEN discount_percent IS NOT NULL AND discount_percent > 0 AND (offer_ends_at IS NULL OR offer_ends_at >= '{$today}') THEN price * (100 - discount_percent) / 100.0 ELSE price END)";
    }

    public function isOnOffer(): bool
    {
        if (! $this->discount_percent) {
            return false;
        }

        return $this->offer_ends_at === null
            || $this->offer_ends_at->format('Y-m-d') >= now()->format('Y-m-d');
    }

    protected function onOffer(): Attribute
    {
        return Attribute::get(fn () => $this->isOnOffer());
    }

    /** The price a buyer pays now: the offer price while an offer is active, otherwise the normal price */
    protected function effectivePrice(): Attribute
    {
        return Attribute::get(function () {
            $price = (float) $this->price;
            if ($this->isOnOffer()) {
                $price = $price * (100 - (int) $this->discount_percent) / 100;
            }

            return number_format($price, 2, '.', '');
        });
    }
    protected function imageUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->image_path ? '/storage/'.$this->image_path : null
        );
    }

    protected function batchCode(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => ($value === null || trim((string) $value) === '') ? null : strtoupper(trim((string) $value))
        );
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_code', 'code');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->whereHas('brand', fn ($b) => $b->where('status', 'approved'));
    }

    public function isExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->isPast();
    }
}
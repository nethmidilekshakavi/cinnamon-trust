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

    protected $appends = ['image_url'];

    // the batch passport (if the seller entered a batch code that exists)
    protected $with = ['passport:code,status,grade,flags'];

    protected $fillable = [
        'brand_id', 'category_id', 'name', 'slug', 'description',
        'quality_level', 'grade', 'ingredients', 'net_quantity', 'unit',
        'production_date', 'expiry_date', 'batch_code', 'quality_notes', 'is_organic',
        'growing_method', 'price', 'stock', 'image_path', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'production_date' => 'date:Y-m-d',
            'expiry_date' => 'date:Y-m-d',
            'price' => 'decimal:2',
            'is_organic' => 'boolean',
            'is_published' => 'boolean',
        ];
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
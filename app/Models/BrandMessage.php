<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandMessage extends Model
{
    protected $fillable = ['brand_id', 'user_id', 'from_admin', 'body'];

    protected function casts(): array
    {
        return ['from_admin' => 'boolean'];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
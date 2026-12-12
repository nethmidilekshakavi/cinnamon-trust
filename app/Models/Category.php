<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'slug'];

    protected $casts = ['is_active' => 'boolean'];

    protected $appends = ['image_url'];

    protected function imageUrl(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::get(function () {
            if ($this->image_path) {
                return '/storage/'.$this->image_path;
            }

            // photos you already put in public/images/categories (named like the category slug)
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                if (file_exists(public_path("images/categories/{$this->slug}.{$ext}"))) {
                    return "/images/categories/{$this->slug}.{$ext}";
                }
            }

            return null;
        });
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
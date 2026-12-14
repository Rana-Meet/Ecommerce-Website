<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'description', 'price', 'discount_price', 'stock',
        'image', 'is_featured', 'is_trending', 'is_active', 'sold_count',
    ];

    protected $casts = [
        'price' => 'float',
        'discount_price' => 'float',
        'stock' => 'integer',
        'sold_count' => 'integer',
        'is_featured' => 'boolean',
        'is_trending' => 'boolean',
        'is_active' => 'boolean',
    ];

    // ---------------------------------------------------------------- relations

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // ------------------------------------------------------------------ scopes

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch($query, $term)
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';

        return $query->where(function ($q) use ($like) {
            $q->where('name', 'like', $like)->orWhere('description', 'like', $like);
        });
    }

    // --------------------------------------------------------------- accessors

    /** The price the customer actually pays (never trust the browser for this). */
    public function getFinalPriceAttribute()
    {
        if ($this->discount_price !== null && $this->discount_price > 0 && $this->discount_price < $this->price) {
            return round((float) $this->discount_price, 2);
        }

        return round((float) $this->price, 2);
    }

    public function getHasDiscountAttribute()
    {
        return $this->final_price < round((float) $this->price, 2);
    }

    public function getDiscountPercentAttribute()
    {
        if (! $this->has_discount || $this->price <= 0) {
            return 0;
        }

        return (int) round((($this->price - $this->final_price) / $this->price) * 100);
    }

    public function getInStockAttribute()
    {
        return $this->stock > 0;
    }

    public function getImageUrlAttribute()
    {
        return static::resolveImage($this->image);
    }

    /**
     * Resolve an image path to a URL.
     * Supports: new uploads (storage/app/public/...), and the old project's
     * files in public/images and public/storage/images.
     */
    public static function resolveImage($path)
    {
        if (! $path) {
            return null;
        }

        if (Storage::disk('public')->exists($path)) {
            return asset('storage/'.$path);
        }

        if (is_file(public_path('images/'.$path))) {
            return asset('images/'.$path);
        }

        if (is_file(public_path('storage/images/'.$path))) {
            return asset('storage/images/'.$path);
        }

        return null;
    }

    public function getPlaceholderIconAttribute()
    {
        return optional($this->category)->icon ?: '📦';
    }
}

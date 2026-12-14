<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'product_name', 'product_image',
        'mrp', 'unit_price', 'quantity', 'line_total',
    ];

    protected $casts = [
        'mrp' => 'float',
        'unit_price' => 'float',
        'line_total' => 'float',
        'quantity' => 'integer',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function getImageUrlAttribute()
    {
        return Product::resolveImage($this->product_image);
    }
}

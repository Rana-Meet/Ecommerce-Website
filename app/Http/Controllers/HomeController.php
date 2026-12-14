<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $base = function () {
            return Product::active()->with('category');
        };

        $featured = $base()->where('is_featured', true)->latest()->take(8)->get();
        $trending = $base()->where('is_trending', true)->latest()->take(8)->get();
        $latest = $base()->latest()->take(8)->get();
        $bestSellers = $base()->where('sold_count', '>', 0)->orderByDesc('sold_count')->take(8)->get();
        $offers = $base()->whereNotNull('discount_price')->whereColumn('discount_price', '<', 'price')
            ->orderByRaw('(price - discount_price) / price DESC')->take(8)->get();

        $categories = Category::active()->withCount(['products' => function ($q) {
            $q->where('is_active', true);
        }])->orderBy('name')->get();

        // Hero slider: brand slide + live product slides
        $slides = collect();
        if ($offers->first()) {
            $slides->push(['type' => 'offer', 'product' => $offers->first()]);
        }
        if ($latest->first()) {
            $slides->push(['type' => 'new', 'product' => $latest->first()]);
        }
        if ($bestSellers->first()) {
            $slides->push(['type' => 'best', 'product' => $bestSellers->first()]);
        }

        return view('home', compact('featured', 'trending', 'latest', 'bestSellers', 'offers', 'categories', 'slides'));
    }
}

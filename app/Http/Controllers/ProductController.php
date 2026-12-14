<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

/** Public catalogue: listing (search / filter / sort) and product details. */
class ProductController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'sort' => ['nullable', 'in:latest,popular,price_asc,price_desc'],
            'min' => ['nullable', 'numeric', 'min:0'],
            'max' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['nullable', 'in:1'],
        ]);

        $sort = $data['sort'] ?? 'latest';

        $query = Product::active()->with('category')->search($data['q'] ?? null);

        if (! empty($data['category'])) {
            $query->where('category_id', $data['category']);
        }
        if (isset($data['min']) && $data['min'] !== null) {
            $query->whereRaw('(CASE WHEN discount_price IS NOT NULL AND discount_price > 0 AND discount_price < price THEN discount_price ELSE price END) >= ?', [$data['min']]);
        }
        if (isset($data['max']) && $data['max'] !== null) {
            $query->whereRaw('(CASE WHEN discount_price IS NOT NULL AND discount_price > 0 AND discount_price < price THEN discount_price ELSE price END) <= ?', [$data['max']]);
        }
        if (! empty($data['stock'])) {
            $query->where('stock', '>', 0);
        }

        $effectivePrice = '(CASE WHEN discount_price IS NOT NULL AND discount_price > 0 AND discount_price < price THEN discount_price ELSE price END)';

        switch ($sort) {
            case 'price_asc':
                $query->orderByRaw($effectivePrice.' ASC');
                break;
            case 'price_desc':
                $query->orderByRaw($effectivePrice.' DESC');
                break;
            case 'popular':
                $query->orderByDesc('sold_count')->latest();
                break;
            default:
                $query->latest();
        }

        $products = $query->paginate(12)->withQueryString();

        $categories = Category::active()->orderBy('name')->get();
        $activeCategory = ! empty($data['category']) ? $categories->firstWhere('id', (int) $data['category']) : null;

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'filters' => $data + ['sort' => $sort],
        ]);
    }

    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);

        $product->load('category', 'images');

        $related = Product::active()->with('category')
            ->where('id', '!=', $product->id)
            ->when($product->category_id, function ($q) use ($product) {
                $q->where('category_id', $product->category_id);
            })
            ->latest()->take(4)->get();

        $gallery = collect();
        if ($product->image_url) {
            $gallery->push($product->image_url);
        }
        foreach ($product->images as $img) {
            if ($img->url) {
                $gallery->push($img->url);
            }
        }

        return view('products.show', compact('product', 'related', 'gallery'));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category')
            ->search($request->query('q'))
            ->when($request->filled('category'), function ($q) use ($request) {
                $q->where('category_id', $request->query('category'));
            })
            ->when($request->query('stock') === 'low', function ($q) {
                $q->where('stock', '<=', DashboardController::LOW_STOCK);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'stock' => 0]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        // `image` is NOT NULL in the legacy schema, so "no image" is an empty string
        $data['image'] = $request->hasFile('image') ? $request->file('image')->store('products', 'public') : '';

        $product = Product::create($data);
        $this->storeGallery($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product->load('images'),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $this->deleteFile($product->image);
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($data);

        // remove ticked gallery images
        $remove = (array) $request->input('remove_images', []);
        if ($remove) {
            foreach ($product->images()->whereIn('id', $remove)->get() as $img) {
                $this->deleteFile($img->path);
                $img->delete();
            }
        }

        $this->storeGallery($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        // Past orders keep their own snapshot of name/price/image, so deleting is safe.
        // (Their image copy stays on disk only if an order references it.)
        $referenced = $product->orderItems()->exists();

        if (! $referenced) {
            $this->deleteFile($product->image);
            foreach ($product->images as $img) {
                $this->deleteFile($img->path);
            }
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    // ------------------------------------------------------------------ helpers

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'images' => ['nullable', 'array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'discount_price.lt' => 'The discount price must be lower than the regular price.',
            'image.max' => 'The image may not be larger than 2 MB.',
            'images.*.max' => 'Each gallery image may not be larger than 2 MB.',
        ]);

        unset($data['image'], $data['images']);

        if (empty($data['discount_price'])) {
            $data['discount_price'] = null;
        }

        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_trending'] = $request->boolean('is_trending');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    protected function storeGallery(Request $request, Product $product): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $order = (int) $product->images()->max('sort_order');
        foreach ($request->file('images') as $file) {
            $product->images()->create([
                'path' => $file->store('products', 'public'),
                'sort_order' => ++$order,
            ]);
        }
    }

    protected function deleteFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}

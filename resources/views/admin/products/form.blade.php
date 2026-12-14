@extends('layouts.admin')
@php $editing = $product->exists; @endphp
@section('title', $editing ? 'Edit product' : 'Add product')
@section('content')
<div class="admin-top"><h1>{{ $editing ? 'Edit product' : 'Add product' }}</h1><a href="{{ route('admin.products.index') }}" class="btn btn-ghost">← Back</a></div>

<form method="POST" enctype="multipart/form-data" data-once
      action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}">
    @csrf @if($editing) @method('PUT') @endif
    <div class="form-grid">
        <div class="card">
            <div class="field @error('name') has-error @enderror"><label>Product name *</label><input type="text" name="name" value="{{ old('name', $product->name) }}" required maxlength="255">@error('name')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field @error('description') has-error @enderror"><label>Description *</label><textarea name="description" required maxlength="5000">{{ old('description', $product->description) }}</textarea>@error('description')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="grid-3">
                <div class="field @error('price') has-error @enderror"><label>Price (₹) *</label><input type="number" step="0.01" min="1" name="price" value="{{ old('price', $product->price) }}" required>@error('price')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field @error('discount_price') has-error @enderror"><label>Discount price (₹)</label><input type="number" step="0.01" min="0" name="discount_price" value="{{ old('discount_price', $product->discount_price) }}"><div class="hint">Leave empty for no discount.</div>@error('discount_price')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field @error('stock') has-error @enderror"><label>Stock quantity *</label><input type="number" min="0" name="stock" value="{{ old('stock', $product->stock) }}" required>@error('stock')<div class="error">{{ $message }}</div>@enderror</div>
            </div>
            <div class="field"><label>Category</label><select name="category_id"><option value="">— None —</option>@foreach($categories as $c)<option value="{{ $c->id }}" {{ old('category_id', $product->category_id) == $c->id ? 'selected' : '' }}>{{ $c->icon }} {{ $c->name }}</option>@endforeach</select>@error('category_id')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="flex gap wrap">
                <label class="check"><input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }}> Active (visible in store)</label>
                <label class="check"><input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}> Featured</label>
                <label class="check"><input type="checkbox" name="is_trending" value="1" {{ old('is_trending', $product->is_trending) ? 'checked' : '' }}> Trending</label>
            </div>
        </div>
        <div class="card">
            <h3 class="mb-2">Main image</h3>
            <div class="img-preview" id="preview">@if($product->image_url)<img src="{{ $product->image_url }}" alt="">@else 🖼️ @endif</div>
            <div class="field @error('image') has-error @enderror"><input type="file" name="image" id="imageInput" accept="image/png,image/jpeg,image/webp"><div class="hint">JPG, PNG or WEBP · max 2 MB</div>@error('image')<div class="error">{{ $message }}</div>@enderror</div>
            <h3 class="mb-2 mt-3">Extra gallery images</h3>
            @if($editing && $product->images->count())
                <div class="gal">@foreach($product->images as $img)<label title="Tick to remove"><img src="{{ $img->url }}" alt=""><input type="checkbox" name="remove_images[]" value="{{ $img->id }}"></label>@endforeach</div>
                <div class="hint mb-2">Tick an image to remove it when you save.</div>
            @endif
            <div class="field @error('images.*') has-error @enderror"><input type="file" name="images[]" multiple accept="image/png,image/jpeg,image/webp"><div class="hint">Up to 6 images · max 2 MB each</div>@error('images.*')<div class="error">{{ $message }}</div>@enderror @error('images')<div class="error">{{ $message }}</div>@enderror</div>
        </div>
    </div>
    <div class="mt-3"><button class="btn btn-primary" type="submit">{{ $editing ? 'Save changes' : 'Create product' }}</button></div>
</form>
@endsection
@push('scripts')
<script>document.getElementById('imageInput').addEventListener('change',function(e){var f=e.target.files[0];if(!f)return;var r=new FileReader();r.onload=function(x){document.getElementById('preview').innerHTML='<img src="'+x.target.result+'" alt="">'};r.readAsDataURL(f)});</script>
@endpush

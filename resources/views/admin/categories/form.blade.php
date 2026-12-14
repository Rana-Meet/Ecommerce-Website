@extends('layouts.admin')
@php $editing = $category->exists; @endphp
@section('title', $editing ? 'Edit category' : 'Add category')
@section('content')
<div class="admin-top"><h1>{{ $editing ? 'Edit category' : 'Add category' }}</h1><a href="{{ route('admin.categories.index') }}" class="btn btn-ghost">← Back</a></div>
<form method="POST" class="card" style="max-width:640px" data-once action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
    @csrf @if($editing) @method('PUT') @endif
    <div class="field @error('name') has-error @enderror"><label>Name *</label><input type="text" name="name" value="{{ old('name', $category->name) }}" required maxlength="100">@error('name')<div class="error">{{ $message }}</div>@enderror</div>
    <div class="field"><label>Icon (emoji)</label><input type="text" name="icon" value="{{ old('icon', $category->icon) }}" maxlength="16" placeholder="📱"><div class="hint">Shown on the home page category cards.</div>@error('icon')<div class="error">{{ $message }}</div>@enderror</div>
    <div class="field"><label>Description</label><textarea name="description" maxlength="1000" style="min-height:80px">{{ old('description', $category->description) }}</textarea></div>
    <label class="check mb-2"><input type="checkbox" name="is_active" value="1" {{ old('is_active', $category->is_active) ? 'checked' : '' }}> Active</label>
    <button class="btn btn-primary" type="submit">{{ $editing ? 'Save changes' : 'Create category' }}</button>
</form>
@endsection

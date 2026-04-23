@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">
            {{ $category ? '✏️ Edit Marketplace Category' : '➕ Add Marketplace Category' }}
        </h2>
    </div>

    <div class="p-5">
        <form action="{{ route('admin.marketplace.category.save', $category->id ?? '') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="grid grid-cols-12 gap-4">
                <!-- Name -->
                <div class="col-span-12 md:col-span-6">
                    <label class="block font-medium text-sm text-gray-700 mb-1">Category Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $category->name ?? '') }}" class="form-control w-full">
                    @error('name')
                        <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Status -->
                <div class="col-span-12 md:col-span-6">
                    <label class="block font-medium text-sm text-gray-700 mb-1">Status</label>
                    <select name="status" class="form-control w-full">
                        <option value="1" {{ old('status', $category->status ?? 1) == 1 ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ old('status', $category->status ?? 1) == 0 ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>

                <!-- Description -->
                <div class="col-span-12">
                    <label class="block font-medium text-sm text-gray-700 mb-1">Description <span class="text-red-500">*</span></label>
                    <textarea name="description" rows="4" class="form-control w-full">{{ old('description', $category->description ?? '') }}</textarea>
                    @error('description')
                        <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Image -->
                <div class="col-span-12 md:col-span-6">
                    <label class="block font-medium text-sm text-gray-700 mb-1">Category Image</label>
                    <input type="file" name="image" class="form-control w-full">
                    @error('image')
                        <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
                    @enderror

                    @if(!empty($category->image))
                        <div class="mt-2">
                            <img src="{{ asset('storage/' . $category->image) }}" class="w-24 h-24 object-cover rounded" alt="Category Image">
                        </div>
                    @endif
                </div>
            </div>

            <div class="mt-5">
                <button type="submit" class="btn btn-primary">{{ $category ? 'Update' : 'Create' }}</button>
                <a href="{{ route('admin.marketplace.category.index') }}" class="btn btn-secondary ml-2">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

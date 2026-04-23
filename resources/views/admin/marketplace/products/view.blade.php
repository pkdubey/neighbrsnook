@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">👁️ Product Details</h2>
        <a href="{{ route('admin.marketplace.products.index') }}" class="btn btn-secondary ml-3">← Back to List</a>

    </div>
    <div class="p-5">
        <div class="grid grid-cols-12 gap-4">
            <!-- Product Title -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Product Title</label>
                <div class="form-control w-full">{{ $product->p_title }}</div>
            </div>

            <!-- Category -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Category</label>
                <div class="form-control w-full">{{ $product->category->name ?? 'N/A' }}</div>
            </div>

            <!-- Price -->
            <div class="col-span-12 md:col-span-4">
                <label class="block font-medium text-sm text-gray-700 mb-1">Sale Price</label>
                <div class="form-control w-full">₹{{ $product->sale_price }}</div>
            </div>

            <!-- Quantity -->
            <div class="col-span-12 md:col-span-4">
                <label class="block font-medium text-sm text-gray-700 mb-1">Stock</label>
                <div class="form-control w-full">{{ $product->p_quantity }}</div>
            </div>

            <!-- Sale Type -->
            <div class="col-span-12 md:col-span-4">
                <label class="block font-medium text-sm text-gray-700 mb-1">Sale Type</label>
                <div class="form-control w-full">{{ ucfirst($product->sale_type) }}</div>
            </div>

            <!-- Neighborhood -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Neighborhood</label>
                <div class="form-control w-full">{{ $product->neighborhood->name ?? 'N/A' }}</div>
            </div>

            <!-- Seller -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Seller</label>
                <div class="form-control w-full">
                    {{ $product->user->first_name ?? 'N/A' }} (ID: {{ $product->user->id ?? 'N/A' }})
                </div>
            </div>

            <!-- Status -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Status</label>
                <div class="form-control w-full">
                    <span class="px-2 py-1 rounded {{ $product->p_status ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                        {{ $product->p_status ? 'Active' : 'Inactive' }}
                    </span>
                </div>
            </div>

            <!-- Created / Updated -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Created / Updated</label>
                <div class="form-control w-full">
                    {{ \Carbon\Carbon::parse($product->created_at)->format('d-m-Y H:i:s') }} /
                    {{ \Carbon\Carbon::parse($product->updated_at)->format('d-m-Y H:i:s') }}
                </div>
            </div>

            <!-- Description -->
            <div class="col-span-12">
                <label class="block font-medium text-sm text-gray-700 mb-1">Description</label>
                <div class="form-control w-full">{{ $product->p_description }}</div>
            </div>

            <!-- Product Images -->
           @if($product->images->count())
<div class="col-span-12 mt-4">
    <label class="block font-medium text-sm text-gray-700 mb-2">
        Product Media
    </label>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @foreach($product->images as $media)

            @php
                $path = asset('storage/' . $media->image_path);
                $ext  = strtolower(pathinfo($media->image_path, PATHINFO_EXTENSION));
                $isVideo = in_array($ext, ['mp4', 'mov', 'avi', 'mkv', 'webm']);
            @endphp

            <div class="border rounded overflow-hidden p-1">

                {{-- 🎥 VIDEO --}}
                @if($isVideo || $media->type === 'video')
                    <video controls style="width:150px; height:100px; object-fit:cover">
                        <source src="{{ $path }}" type="video/{{ $ext }}">
                        Your browser does not support the video tag.
                    </video>

                {{-- 🖼 IMAGE --}}
                @else
                    <img 
                        src="{{ $path }}"
                        alt="Media"
                        style="width:150px; height:100px; object-fit:cover"
                    >
                @endif

            </div>

        @endforeach
    </div>
</div>
@endif


            <div class="col-span-12">
                <a href="{{ route('admin.marketplace.products.delete', $product->id) }}" class="btn btn-danger">Delete Product</a>
            </div>

          
        </div>
    </div>
</div>
@endsection
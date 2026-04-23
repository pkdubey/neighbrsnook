@extends('admin.layout.app')

@section('content')
<div class="intro-y flex items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">Edit Sponsor Banner</h2>
</div>

<div class="intro-y box p-5 mt-5">
    <form action="{{ route('nearby.sponsor-banners.update', $banner->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        
        <div class="grid grid-cols-12 gap-4">
            <div class="col-span-12 lg:col-span-6">
                <label class="form-label">Business *</label>
                <select name="business_id" class="form-select" required>
                    @foreach($businesses as $business)
                    <option value="{{ $business->id }}" {{ $banner->business_id == $business->id ? 'selected' : '' }}>
                        {{ $business->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="col-span-12 lg:col-span-6">
                <label class="form-label">Title *</label>
                <input type="text" name="title" class="form-control" value="{{ $banner->title }}" required>
            </div>

            <div class="col-span-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3">{{ $banner->description }}</textarea>
            </div>

            <div class="col-span-12 lg:col-span-4">
                <label class="form-label">Start Date *</label>
                <input type="date" name="start_date" class="form-control" value="{{ $banner->start_date->format('Y-m-d') }}" required>
            </div>

            <div class="col-span-12 lg:col-span-4">
                <label class="form-label">End Date *</label>
                <input type="date" name="end_date" class="form-control" value="{{ $banner->end_date->format('Y-m-d') }}" required>
            </div>

            <div class="col-span-12 lg:col-span-4">
                <label class="form-label">Priority</label>
                <input type="number" name="priority" class="form-control" value="{{ $banner->priority }}">
            </div>

            <div class="col-span-12">
                <label class="form-label">Existing Images</label>
                @if($banner->images && $banner->images->count() > 0)
                <div class="flex gap-3 flex-wrap mb-3">
                    @foreach($banner->images as $image)
                    <div class="relative">
                        <img src="{{ asset('storage/' . $image->image_path) }}" class="w-32 h-32 object-cover rounded" onerror="this.src='{{ asset('images/placeholder.png') }}'">
                        <button type="button" class="absolute top-0 right-0 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center" 
                                onclick="deleteImage({{ $image->id }})">×</button>
                        @if($image->is_primary)
                        <span class="absolute bottom-0 left-0 bg-blue-500 text-white text-xs px-2 py-1">Primary</span>
                        @endif
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-gray-500 text-sm">No images uploaded yet.</p>
                @endif
            </div>

            <div class="col-span-12">
                <label class="form-label">Add New Images (Optional)</label>
                <input type="file" name="images[]" class="form-control" multiple accept="image/*">
            </div>

            <div class="col-span-12">
                <label class="flex items-center">
                    <input type="checkbox" name="status" value="1" {{ $banner->status ? 'checked' : '' }} class="form-check-input">
                    <span class="ml-2">Active</span>
                </label>
            </div>
        </div>

        <div class="flex gap-2 mt-5">
            <button type="submit" class="btn btn-primary">Update Banner</button>
            <a href="{{ route('nearby.sponsor-banners.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<form id="delete-image-form" method="POST" style="display:none;">
    @csrf
    @method('DELETE')
</form>
@endsection

@push('scripts')
<script>
function deleteImage(imageId) {
    if(confirm('Delete this image?')) {
        const form = document.getElementById('delete-image-form');
        form.action = '/admin/nearby/sponsor-banners/image/' + imageId;
        form.submit();
    }
}
</script>
@endpush

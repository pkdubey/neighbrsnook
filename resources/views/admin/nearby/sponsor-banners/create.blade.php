@extends('admin.layout.app')

@section('content')
<div class="intro-y flex items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">Create Sponsor Banner</h2>
</div>

<div class="intro-y box p-5 mt-5">
    <form action="{{ route('nearby.sponsor-banners.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        
        <div class="grid grid-cols-12 gap-4">
            <div class="col-span-12 lg:col-span-6">
                <label class="form-label">Business *</label>
                <select name="business_id" class="form-select" required>
                    <option value="">Select Business</option>
                    @foreach($businesses as $business)
                    <option value="{{ $business->id }}">{{ $business->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-span-12 lg:col-span-6">
                <label class="form-label">Title *</label>
                <input type="text" name="title" class="form-control" required>
            </div>

            <div class="col-span-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3"></textarea>
            </div>

            <div class="col-span-12 lg:col-span-4">
                <label class="form-label">Start Date *</label>
                <input type="date" name="start_date" class="form-control" required>
            </div>

            <div class="col-span-12 lg:col-span-4">
                <label class="form-label">End Date *</label>
                <input type="date" name="end_date" class="form-control" required>
            </div>

            <div class="col-span-12 lg:col-span-4">
                <label class="form-label">Priority</label>
                <input type="number" name="priority" class="form-control" value="0">
            </div>

            <div class="col-span-12">
                <label class="form-label">Banner Images * (Multiple)</label>
                <input type="file" name="images[]" class="form-control" multiple accept="image/*" required>
                <small class="text-gray-600">Select multiple images. First image will be primary.</small>
            </div>

            <div class="col-span-12">
                <label class="flex items-center">
                    <input type="checkbox" name="status" value="1" checked class="form-check-input">
                    <span class="ml-2">Active</span>
                </label>
            </div>
        </div>

        <div class="flex gap-2 mt-5">
            <button type="submit" class="btn btn-primary">Create Banner</button>
            <a href="{{ route('nearby.sponsor-banners.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection

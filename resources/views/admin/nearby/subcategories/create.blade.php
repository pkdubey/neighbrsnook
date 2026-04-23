@extends('admin.layout.app')

@section('content')
<div class="intro-y flex flex-col sm:flex-row items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">
        Add New Nearby Business Subcategory
    </h2>
</div>

<div class="intro-y box mt-5">
    <div class="p-5">
        <form action="{{ route('nearby.subcategories.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            
            <div class="grid grid-cols-12 gap-4">
                <!-- Parent Category -->
                <div class="col-span-12 md:col-span-6">
                    <label for="category_id" class="form-label">Parent Category <span class="text-danger">*</span></label>
                    <select name="category_id" id="category_id" class="form-select w-full @error('category_id') border-danger @enderror" required>
                        <option value="">Select Category</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $selectedCategory) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Subcategory Name -->
                <div class="col-span-12 md:col-span-6">
                    <label for="name" class="form-label">Subcategory Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control w-full @error('name') border-danger @enderror" 
                           id="name" name="name" value="{{ old('name') }}" placeholder="Enter subcategory name" required>
                    @error('name')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Slug -->
                <div class="col-span-12 md:col-span-6">
                    <label for="slug" class="form-label">Slug</label>
                    <input type="text" class="form-control w-full @error('slug') border-danger @enderror" 
                           id="slug" name="slug" value="{{ old('slug') }}" placeholder="url-friendly-name">
                    <div class="text-gray-500 text-xs mt-1">Leave empty to auto-generate from name</div>
                    @error('slug')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Icon Upload -->
                <div class="col-span-12 md:col-span-6">
                    <label for="icon" class="form-label">Subcategory Icon</label>
                    <input type="file" class="form-control w-full @error('icon') border-danger @enderror" 
                           id="icon" name="icon" accept="image/*">
                    <div class="text-gray-500 text-xs mt-1">Recommended: 100x100px, max 2MB</div>
                    @error('icon')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Status -->
                <div class="col-span-12">
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="status" name="status" value="1" checked>
                        <label class="form-check-label" for="status">Active</label>
                    </div>
                </div>
                
                <!-- Synonyms -->
                <div class="col-span-12">
                    <label for="synonyms" class="form-label">Synonyms (comma separated)</label>
                    <input type="text" class="form-control w-full @error('synonyms') border-danger @enderror" 
                           id="synonyms" name="synonyms" value="{{ old('synonyms') }}" 
                           placeholder="e.g. pizza, burger, fast food">
                    <div class="text-gray-500 text-xs mt-1">Words that can be used to search for this subcategory</div>
                    @error('synonyms')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Description -->
                <div class="col-span-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control w-full @error('description') border-danger @enderror" 
                              id="description" name="description" rows="4" 
                              placeholder="Enter subcategory description">{{ old('description') }}</textarea>
                    @error('description')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="mt-5 text-right">
                <a href="{{ route('nearby.subcategories.index') }}" class="btn btn-outline-secondary w-24 mr-2">Cancel</a>
                <button type="submit" class="btn btn-primary w-24">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $('#name').on('keyup', function() {
        if($('#slug').val() == '') {
            let slug = $(this).val()
                .toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
            $('#slug').val(slug);
        }
    });
</script>
@endpush
@extends('admin.layout.app')

@section('content')
<div class="intro-y flex flex-col sm:flex-row items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">
        Edit Business: {{ $business->name }}
    </h2>
</div>

<div class="intro-y box mt-5">
    <div class="p-5">
        <form action="{{ route('nearby.businesses.update', $business->id) }}" method="POST" enctype="multipart/form-data" id="businessUpdateForm">
            @csrf
            <input type="hidden" name="_method" value="PUT">
            
            <!-- Basic Information Section -->
            <div class="border-b border-gray-200 pb-4 mb-4">
                <h3 class="text-lg font-medium text-gray-700">Basic Information</h3>
            </div>
            
            <div class="grid grid-cols-12 gap-4">
                <!-- Business Name -->
                <div class="col-span-12 md:col-span-6">
                    <label for="name" class="form-label">Business Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control w-full @error('name') border-danger @enderror" 
                           id="name" name="name" value="{{ old('name', $business->name) }}" placeholder="Enter business name" required>
                    @error('name')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Slug -->
                <div class="col-span-12 md:col-span-6">
                    <label for="slug" class="form-label">Slug</label>
                    <input type="text" class="form-control w-full @error('slug') border-danger @enderror" 
                           id="slug" name="slug" value="{{ old('slug', $business->slug) }}" placeholder="url-friendly-name">
                    <div class="text-gray-500 text-xs mt-1">Leave empty to auto-generate from name</div>
                    @error('slug')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Owner Name -->
                <div class="col-span-12 md:col-span-6">
                    <label for="owner_name" class="form-label">Owner Name</label>
                    <input type="text" class="form-control w-full @error('owner_name') border-danger @enderror" 
                           id="owner_name" name="owner_name" value="{{ old('owner_name', $business->owner_name) }}" placeholder="Enter owner name">
                    @error('owner_name')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Category -->
                <div class="col-span-12 md:col-span-6">
                    <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                    <select name="category_id" id="category_id" class="form-select w-full @error('category_id') border-danger @enderror" required>
                        <option value="">Select Category</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $business->category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Subcategory -->
                <div class="col-span-12 md:col-span-6">
                    <label for="subcategory_id" class="form-label">Subcategory</label>
                    <select name="subcategory_id" id="subcategory_id" class="form-select w-full @error('subcategory_id') border-danger @enderror">
                        <option value="">Select Subcategory (Optional)</option>
                        @foreach($subcategories as $sub)
                            <option value="{{ $sub->id }}" {{ old('subcategory_id', $business->subcategory_id) == $sub->id ? 'selected' : '' }}>
                                {{ $sub->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('subcategory_id')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Neighborhood -->
                <div class="col-span-12 md:col-span-6">
                    <label for="neighborhood_id" class="form-label">Neighborhood <span class="text-danger">*</span></label>
                    <select name="neighborhood_id" id="neighborhood_id" class="form-select w-full @error('neighborhood_id') border-danger @enderror" required>
                        <option value="">Select Neighborhood</option>
                        @foreach($neighborhoods as $neigh)
                            <option value="{{ $neigh->id }}" {{ old('neighborhood_id', $business->neighborhood_id) == $neigh->id ? 'selected' : '' }}>
                                {{ $neigh->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('neighborhood_id')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Phone -->
                <div class="col-span-12 md:col-span-6">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input type="text" class="form-control w-full @error('phone') border-danger @enderror" 
                           id="phone" name="phone" value="{{ old('phone', $business->phone) }}" placeholder="Enter phone number">
                    @error('phone')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Email -->
                <div class="col-span-12 md:col-span-6">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control w-full @error('email') border-danger @enderror" 
                           id="email" name="email" value="{{ old('email', $business->email) }}" placeholder="Enter email address">
                    @error('email')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Website -->
                <div class="col-span-12 md:col-span-6">
                    <label for="website" class="form-label">Website</label>
                    <input type="url" class="form-control w-full @error('website') border-danger @enderror" 
                           id="website" name="website" value="{{ old('website', $business->website) }}" placeholder="https://example.com">
                    @error('website')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Address -->
                <div class="col-span-12">
                    <label for="address" class="form-label">Address</label>
                    <textarea class="form-control w-full @error('address') border-danger @enderror" 
                              id="address" name="address" rows="2" placeholder="Enter full address">{{ old('address', $business->address) }}</textarea>
                    @error('address')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Latitude/Longitude -->
                <div class="col-span-12 md:col-span-6">
                    <label for="latitude" class="form-label">Latitude</label>
                    <input type="text" class="form-control w-full @error('latitude') border-danger @enderror" 
                           id="latitude" name="latitude" value="{{ old('latitude', $business->latitude) }}" placeholder="e.g. 28.6139">
                    @error('latitude')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-span-12 md:col-span-6">
                    <label for="longitude" class="form-label">Longitude</label>
                    <input type="text" class="form-control w-full @error('longitude') border-danger @enderror" 
                           id="longitude" name="longitude" value="{{ old('longitude', $business->longitude) }}" placeholder="e.g. 77.2090">
                    @error('longitude')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Images Section -->
            <div class="border-b border-gray-200 pb-4 mb-4 mt-6">
                <h3 class="text-lg font-medium text-gray-700">Images</h3>
            </div>
            
            <div class="grid grid-cols-12 gap-4">
                <!-- Featured Image -->
                <div class="col-span-12">
                    <label class="form-label">Current Featured Image</label>
                    @if($business->featured_image)
                        <div class="mt-2 mb-3">
                            <img src="{{ $business->featured_image_url }}" alt="{{ $business->name }}" class="w-48 h-32 object-cover rounded border">
                        </div>
                    @else
                        <p class="text-gray-500 mb-3">No featured image uploaded</p>
                    @endif
                    
                    <label for="featured_image" class="form-label">Change Featured Image (leave empty to keep current)</label>
                    <input type="file" class="form-control w-full @error('featured_image') border-danger @enderror" 
                           id="featured_image" name="featured_image" accept="image/*">
                    <div class="text-gray-500 text-xs mt-1">Upload new image to replace existing one</div>
                    @error('featured_image')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Gallery Images -->
                <div class="col-span-12">
                    <label class="form-label">Current Gallery Images</label>
                    @if($business->galleryImages->count() > 0)
                        <div class="grid grid-cols-4 md:grid-cols-6 gap-3 mt-2 mb-3">
                            @foreach($business->galleryImages as $image)
                            <div class="relative group">
                                <img src="{{ $image->image_url }}" class="w-full h-20 object-cover rounded border">
                                <div class="absolute inset-0 bg-black bg-opacity-50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center rounded">
                                    <input type="checkbox" name="delete_gallery_images[]" value="{{ $image->id }}" class="form-check-input">
                                </div>
                            </div>
                            @endforeach
                        </div>
                        <p class="text-gray-500 text-xs mb-3">Check images to delete</p>
                    @else
                        <p class="text-gray-500 mb-3">No gallery images uploaded</p>
                    @endif
                    
                    <label for="gallery_images" class="form-label">Add New Gallery Images</label>
                    <input type="file" class="form-control w-full @error('gallery_images.*') border-danger @enderror" 
                           id="gallery_images" name="gallery_images[]" accept="image/*" multiple>
                    <div class="text-gray-500 text-xs mt-1">You can select multiple images to add</div>
                    @error('gallery_images.*')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Description Section -->
            <div class="border-b border-gray-200 pb-4 mb-4 mt-6">
                <h3 class="text-lg font-medium text-gray-700">Description & Hours</h3>
            </div>
            
            <div class="grid grid-cols-12 gap-4">
                <!-- Description -->
                <div class="col-span-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control w-full @error('description') border-danger @enderror" 
                              id="description" name="description" rows="4" 
                              placeholder="Enter business description">{{ old('description', $business->description) }}</textarea>
                    @error('description')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Timing (Legacy) -->
                <div class="col-span-12">
                    <label for="timing" class="form-label">Business Hours (Simple Text)</label>
                    <input type="text" class="form-control w-full @error('timing') border-danger @enderror" 
                           id="timing" name="timing" value="{{ old('timing', $business->timing) }}" placeholder="e.g. Mon-Fri: 9AM-9PM, Sat-Sun: 10AM-8PM">
                    <div class="text-gray-500 text-xs mt-1">You can set detailed hours below</div>
                    @error('timing')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Documents Section -->
            <div class="border-b border-gray-200 pb-4 mb-4 mt-6">
                <h3 class="text-lg font-medium text-gray-700">Business Documents</h3>
                <p class="text-gray-500 text-xs">Upload required business documents</p>
            </div>

            <!-- Existing Documents -->
            @if($business->documents->count() > 0)
            <div class="mb-4">
                <label class="form-label">Existing Documents (check to delete)</label>
                <div class="grid grid-cols-12 gap-3 mb-2 font-medium text-sm">
                    <div class="col-span-3">Document Type</div>
                    <div class="col-span-2">Number</div>
                    <div class="col-span-2">Expiry Date</div>
                    <div class="col-span-3">File</div>
                    <div class="col-span-2">Action</div>
                </div>
                @foreach($business->documents as $index => $doc)
                <div class="grid grid-cols-12 gap-3 mb-2 p-2 bg-gray-50 rounded">
                    <div class="col-span-3">
                        {{ $doc->documentType->name ?? $doc->document_type }}
                        @if($doc->is_mandatory)
                            <span class="text-danger">*</span>
                        @endif
                    </div>
                    <div class="col-span-2">{{ $doc->document_number }}</div>
                    <div class="col-span-2">
                        @if($doc->expiry_date)
                            {{ $doc->expiry_date->format('d/m/Y') }}
                            @if($doc->is_expired)
                                <span class="text-danger">(Expired)</span>
                            @endif
                        @else
                            N/A
                        @endif
                    </div>
                    <div class="col-span-3">
                        <a href="{{ $doc->document_url }}" target="_blank" class="text-primary">View File</a>
                        ({{ $doc->file_size_formatted }})
                    </div>
                    <div class="col-span-2">
                        <input type="checkbox" name="delete_documents[]" value="{{ $doc->id }}" class="form-check-input">
                        <label class="ml-1">Delete</label>
                    </div>
                    <input type="hidden" name="documents[{{ $index }}][id]" value="{{ $doc->id }}">
                    <input type="hidden" name="documents[{{ $index }}][type]" value="{{ $doc->document_type }}">
                </div>
                @endforeach
            </div>
            @endif

            <!-- Add New Documents -->
            <div class="documents-container">
                <div class="grid grid-cols-12 gap-4 mb-3 document-row">
                    <div class="col-span-12 md:col-span-3">
                        <label class="form-label">Document Type</label>
                        <select name="documents[{{ $business->documents->count() }}][type]" class="form-select w-full">
                            <option value="">Select Document Type</option>
                            @foreach($documentTypes as $docType)
                                <option value="{{ $docType->slug }}">{{ $docType->name }} {{ $docType->is_mandatory ? '*' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-2">
                        <label class="form-label">Document Number</label>
                        <input type="text" name="documents[{{ $business->documents->count() }}][number]" class="form-control w-full" placeholder="Document Number">
                    </div>
                    <div class="col-span-12 md:col-span-2">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="documents[{{ $business->documents->count() }}][expiry_date]" class="form-control w-full">
                    </div>
                    <div class="col-span-12 md:col-span-3">
                        <label class="form-label">Upload File</label>
                        <input type="file" name="documents[{{ $business->documents->count() }}][file]" class="form-control w-full" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <div class="col-span-12 md:col-span-2 flex items-end">
                        <button type="button" class="btn btn-success btn-sm add-document-row">
                            <i data-lucide="plus" class="w-4 h-4"></i> Add More
                        </button>
                    </div>
                </div>
            </div>

            <!-- Menu/Rates/Tariff Section -->
            <div class="border-b border-gray-200 pb-4 mb-4 mt-6">
                <h3 class="text-lg font-medium text-gray-700">Menu / Rates / Tariff / Others</h3>
                <p class="text-gray-500 text-xs">Upload menu cards, rate lists, tariff sheets or other documents</p>
            </div>

            <!-- Existing Attachments -->
            @php
                $attachments = $business->documents->whereIn('document_type', ['menu', 'rates', 'tariff', 'others']);
            @endphp
            @if($attachments->count() > 0)
            <div class="mb-4">
                <label class="form-label">Existing Attachments (check to delete)</label>
                <div class="grid grid-cols-12 gap-3 mb-2 font-medium text-sm">
                    <div class="col-span-3">Type</div>
                    <div class="col-span-3">Title</div>
                    <div class="col-span-4">File</div>
                    <div class="col-span-2">Action</div>
                </div>
                @foreach($attachments as $attachment)
                <div class="grid grid-cols-12 gap-3 mb-2 p-2 bg-gray-50 rounded">
                    <div class="col-span-3">
                        <span class="badge badge-primary">{{ ucfirst($attachment->document_type) }}</span>
                    </div>
                    <div class="col-span-3">{{ $attachment->document_name }}</div>
                    <div class="col-span-4">
                        <a href="{{ $attachment->document_url }}" target="_blank" class="text-primary">View File</a>
                        ({{ $attachment->file_size_formatted }})
                    </div>
                    <div class="col-span-2">
                        <input type="checkbox" name="delete_documents[]" value="{{ $attachment->id }}" class="form-check-input">
                        <label class="ml-1">Delete</label>
                    </div>
                </div>
                @endforeach
            </div>
            @endif

            <!-- Add New Attachments -->
            <div class="attachments-container">
                <div class="grid grid-cols-12 gap-4 mb-3 attachment-row">
                    <div class="col-span-12 md:col-span-3">
                        <label class="form-label">Type</label>
                        <select name="attachments[0][type]" class="form-select w-full">
                            <option value="">Select Type</option>
                            <option value="menu">Menu</option>
                            <option value="rates">Rates</option>
                            <option value="tariff">Tariff</option>
                            <option value="others">Others</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-2">
                        <label class="form-label">Title</label>
                        <input type="text" name="attachments[0][title]" class="form-control w-full" placeholder="e.g. Lunch Menu">
                    </div>
                    <div class="col-span-12 md:col-span-5">
                        <label class="form-label">Upload Files (Multiple)</label>
                        <input type="file" name="attachments[0][files][]" class="form-control w-full" accept=".pdf,.jpg,.jpeg,.png" multiple>
                        <div class="text-gray-500 text-xs mt-1">You can select multiple images or PDFs</div>
                    </div>
                    <div class="col-span-12 md:col-span-2 flex items-end">
                        <button type="button" class="btn btn-success btn-sm add-attachment-row">
                            <i data-lucide="plus" class="w-4 h-4"></i> Add More
                        </button>
                    </div>
                </div>
            </div>

            <!-- Business Hours Section (Detailed) -->
            <div class="border-b border-gray-200 pb-4 mb-4 mt-6">
                <h3 class="text-lg font-medium text-gray-700">Detailed Business Hours</h3>
                <p class="text-gray-500 text-xs">Set operating hours for each day of the week</p>
            </div>
            
            <div class="business-hours-container">
                @php
                    $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    $businessHours = $business->businessHours->keyBy('day_of_week');
                @endphp
                
                @foreach($days as $index => $day)
                    @php
                        $hours = $businessHours[$index] ?? null;
                    @endphp
                    <div class="grid grid-cols-12 gap-3 mb-3 p-3 bg-gray-50 rounded">
                        <div class="col-span-12 md:col-span-1 font-medium">{{ $day }}</div>
                        
                        @if($hours)
                            <input type="hidden" name="business_hours[{{ $index }}][id]" value="{{ $hours->id }}">
                        @endif
                        
                        <div class="col-span-12 md:col-span-1">
                            <label class="flex items-center">
                                <input type="checkbox" name="business_hours[{{ $index }}][is_closed]" value="1" 
                                    class="form-check-input closed-checkbox" data-day="{{ $index }}"
                                    {{ $hours && $hours->is_closed ? 'checked' : '' }}>
                                <span class="ml-2">Closed</span>
                            </label>
                        </div>
                        <div class="col-span-12 md:col-span-1">
                            <label class="flex items-center">
                                <input type="checkbox" name="business_hours[{{ $index }}][is_24_hours]" value="1" 
                                    class="form-check-input hours-24-checkbox" data-day="{{ $index }}"
                                    {{ $hours && $hours->is_24_hours ? 'checked' : '' }}>
                                <span class="ml-2">24 Hours</span>
                            </label>
                        </div>
                        <div class="col-span-12 md:col-span-2">
                            <label class="form-label text-xs">Open Time</label>
                            <input type="time" name="business_hours[{{ $index }}][open_time]" 
                                class="form-control w-full open-time" data-day="{{ $index }}" 
                                value="{{ $hours && $hours->open_time ? $hours->open_time->format('H:i') : '' }}"
                                {{ $hours && ($hours->is_closed || $hours->is_24_hours) ? 'disabled' : '' }}>
                        </div>
                        <div class="col-span-12 md:col-span-2">
                            <label class="form-label text-xs">Close Time</label>
                            <input type="time" name="business_hours[{{ $index }}][close_time]" 
                                class="form-control w-full close-time" data-day="{{ $index }}"
                                value="{{ $hours && $hours->close_time ? $hours->close_time->format('H:i') : '' }}"
                                {{ $hours && ($hours->is_closed || $hours->is_24_hours) ? 'disabled' : '' }}>
                        </div>
                        <div class="col-span-12 md:col-span-2">
                            <label class="form-label text-xs">Break Start</label>
                            <input type="time" name="business_hours[{{ $index }}][break_start]" 
                                class="form-control w-full break-start" data-day="{{ $index }}"
                                value="{{ $hours && $hours->break_start ? $hours->break_start->format('H:i') : '' }}"
                                {{ $hours && ($hours->is_closed || $hours->is_24_hours) ? 'disabled' : '' }}>
                        </div>
                        <div class="col-span-12 md:col-span-2">
                            <label class="form-label text-xs">Break End</label>
                            <input type="time" name="business_hours[{{ $index }}][break_end]" 
                                class="form-control w-full break-end" data-day="{{ $index }}"
                                value="{{ $hours && $hours->break_end ? $hours->break_end->format('H:i') : '' }}"
                                {{ $hours && ($hours->is_closed || $hours->is_24_hours) ? 'disabled' : '' }}>
                        </div>
                        <div class="col-span-12 md:col-span-1">
                            <label class="form-label text-xs">Slot Duration</label>
                            <input type="number" name="business_hours[{{ $index }}][slot_duration]" 
                                class="form-control w-full" placeholder="mins"
                                value="{{ $hours && $hours->slot_duration ? $hours->slot_duration : 60 }}"
                                min="15" step="15">
                        </div>
                        <input type="hidden" name="business_hours[{{ $index }}][day_of_week]" value="{{ $index }}">
                    </div>
                @endforeach
            </div>

            <!-- Submit Buttons -->
            <div class="mt-5 text-right">
                <a href="{{ route('nearby.businesses.index') }}" class="btn btn-outline-secondary w-24 mr-2">Cancel</a>
                <button type="submit" class="btn btn-primary w-24">Update</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $('#name').on('keyup', function() {
        if($('#slug').val() == '' || $('#slug').val() == '{{ $business->slug }}') {
            let slug = $(this).val()
                .toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
            $('#slug').val(slug);
        }
    });
    
    $('#category_id').on('change', function() {
        let categoryId = $(this).val();
        let subcategorySelect = $('#subcategory_id');
        let currentSubcategory = '{{ $business->subcategory_id }}';
        
        subcategorySelect.html('<option value="">Loading...</option>');
        
        if(categoryId) {
            $.ajax({
                url: '{{ route('nearby.subcategories.by-category') }}',
                type: 'GET',
                data: { category_id: categoryId },
                success: function(data) {
                    subcategorySelect.html('<option value="">Select Subcategory (Optional)</option>');
                    $.each(data, function(key, value) {
                        let selected = (value.id == currentSubcategory) ? 'selected' : '';
                        subcategorySelect.append('<option value="' + value.id + '" ' + selected + '>' + value.name + '</option>');
                    });
                },
                error: function() {
                    subcategorySelect.html('<option value="">Error loading subcategories</option>');
                }
            });
        } else {
            subcategorySelect.html('<option value="">Select Subcategory (Optional)</option>');
        }
    });

    // Add more document rows
    let documentRowIndex = {{ $business->documents->count() + 1 }};
    $('.add-document-row').on('click', function() {
        let newRow = `
            <div class="grid grid-cols-12 gap-4 mb-3 document-row">
                <div class="col-span-12 md:col-span-3">
                    <select name="documents[${documentRowIndex}][type]" class="form-select w-full">
                        <option value="">Select Document Type</option>
                        @foreach($documentTypes as $docType)
                            <option value="{{ $docType->slug }}">{{ $docType->name }} {{ $docType->is_mandatory ? '*' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-12 md:col-span-2">
                    <input type="text" name="documents[${documentRowIndex}][number]" class="form-control w-full" placeholder="Document Number">
                </div>
                <div class="col-span-12 md:col-span-2">
                    <input type="date" name="documents[${documentRowIndex}][expiry_date]" class="form-control w-full">
                </div>
                <div class="col-span-12 md:col-span-3">
                    <input type="file" name="documents[${documentRowIndex}][file]" class="form-control w-full" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="col-span-12 md:col-span-2 flex items-end">
                    <button type="button" class="btn btn-danger btn-sm remove-document-row">
                        <i data-lucide="trash" class="w-4 h-4"></i> Remove
                    </button>
                </div>
            </div>
        `;
        $('.documents-container').append(newRow);
        documentRowIndex++;
        
        // Reinitialize lucide icons
        if (typeof lucide !== 'undefined' && lucide.createIcons) {
            lucide.createIcons();
        }
    });

    // Remove document row
    $(document).on('click', '.remove-document-row', function() {
        $(this).closest('.document-row').remove();
    });

    // Add more attachment rows (Menu/Rates/Tariff)
    let attachmentRowIndex = 1;
    $('.add-attachment-row').on('click', function() {
        let newRow = `
            <div class="grid grid-cols-12 gap-4 mb-3 attachment-row">
                <div class="col-span-12 md:col-span-3">
                    <select name="attachments[${attachmentRowIndex}][type]" class="form-select w-full">
                        <option value="">Select Type</option>
                        <option value="menu">Menu</option>
                        <option value="rates">Rates</option>
                        <option value="tariff">Tariff</option>
                        <option value="others">Others</option>
                    </select>
                </div>
                <div class="col-span-12 md:col-span-2">
                    <input type="text" name="attachments[${attachmentRowIndex}][title]" class="form-control w-full" placeholder="e.g. Lunch Menu">
                </div>
                <div class="col-span-12 md:col-span-5">
                    <input type="file" name="attachments[${attachmentRowIndex}][files][]" class="form-control w-full" accept=".pdf,.jpg,.jpeg,.png" multiple>
                    <div class="text-gray-500 text-xs mt-1">You can select multiple images or PDFs</div>
                </div>
                <div class="col-span-12 md:col-span-2 flex items-end">
                    <button type="button" class="btn btn-danger btn-sm remove-attachment-row">
                        <i data-lucide="trash" class="w-4 h-4"></i> Remove
                    </button>
                </div>
            </div>
        `;
        $('.attachments-container').append(newRow);
        attachmentRowIndex++;
        
        if (typeof lucide !== 'undefined' && lucide.createIcons) {
            lucide.createIcons();
        }
    });

    // Remove attachment row
    $(document).on('click', '.remove-attachment-row', function() {
        $(this).closest('.attachment-row').remove();
    });

    // Business Hours Logic
    function toggleTimeInputs(day, disabled) {
        $(`.open-time[data-day="${day}"]`).prop('disabled', disabled);
        $(`.close-time[data-day="${day}"]`).prop('disabled', disabled);
        $(`.break-start[data-day="${day}"]`).prop('disabled', disabled);
        $(`.break-end[data-day="${day}"]`).prop('disabled', disabled);
    }

    // Closed checkbox handler
    $('.closed-checkbox').on('change', function() {
        let day = $(this).data('day');
        let isChecked = $(this).is(':checked');
        let hours24Checkbox = $(`.hours-24-checkbox[data-day="${day}"]`);
        
        if (isChecked) {
            hours24Checkbox.prop('checked', false).prop('disabled', true);
            toggleTimeInputs(day, true);
        } else {
            hours24Checkbox.prop('disabled', false);
            if (!hours24Checkbox.is(':checked')) {
                toggleTimeInputs(day, false);
            }
        }
    });

    // 24 Hours checkbox handler
    $('.hours-24-checkbox').on('change', function() {
        let day = $(this).data('day');
        let isChecked = $(this).is(':checked');
        let closedCheckbox = $(`.closed-checkbox[data-day="${day}"]`);
        
        if (isChecked) {
            closedCheckbox.prop('checked', false).prop('disabled', true);
            toggleTimeInputs(day, true);
        } else {
            closedCheckbox.prop('disabled', false);
            if (!closedCheckbox.is(':checked')) {
                toggleTimeInputs(day, false);
            }
        }
    });

    // Initialize time inputs based on initial checkbox states
    $(document).ready(function() {
        for (let i = 0; i < 7; i++) {
            let closedChecked = $(`.closed-checkbox[data-day="${i}"]`).is(':checked');
            let hours24Checked = $(`.hours-24-checkbox[data-day="${i}"]`).is(':checked');
            
            if (closedChecked || hours24Checked) {
                toggleTimeInputs(i, true);
            }
        }
    });
</script>
@endpush
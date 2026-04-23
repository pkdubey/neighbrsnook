@extends('admin.layout.app')

@section('content')
<div class="intro-y flex flex-col sm:flex-row items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">
        Add New Nearby Business
    </h2>
</div>

<div class="intro-y box mt-5">
    <div class="p-5">
        <form action="{{ route('nearby.businesses.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            
            <!-- Basic Information Section -->
            <div class="border-b border-gray-200 pb-4 mb-4">
                <h3 class="text-lg font-medium text-gray-700">Basic Information</h3>
            </div>
            
            <div class="grid grid-cols-12 gap-4">
                <!-- Business Name -->
                <div class="col-span-12 md:col-span-6">
                    <label for="name" class="form-label">Business Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control w-full @error('name') border-danger @enderror" 
                           id="name" name="name" value="{{ old('name') }}" placeholder="Enter business name" required>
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
                
                <!-- Owner Name -->
                <div class="col-span-12 md:col-span-6">
                    <label for="owner_name" class="form-label">Owner Name</label>
                    <input type="text" class="form-control w-full @error('owner_name') border-danger @enderror" 
                           id="owner_name" name="owner_name" value="{{ old('owner_name') }}" placeholder="Enter owner name">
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
                            <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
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
                            <option value="{{ $neigh->id }}" {{ old('neighborhood_id') == $neigh->id ? 'selected' : '' }}>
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
                           id="phone" name="phone" value="{{ old('phone') }}" placeholder="Enter phone number">
                    @error('phone')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Email -->
                <div class="col-span-12 md:col-span-6">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control w-full @error('email') border-danger @enderror" 
                           id="email" name="email" value="{{ old('email') }}" placeholder="Enter email address">
                    @error('email')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Website -->
                <div class="col-span-12 md:col-span-6">
                    <label for="website" class="form-label">Website</label>
                    <input type="url" class="form-control w-full @error('website') border-danger @enderror" 
                           id="website" name="website" value="{{ old('website') }}" placeholder="https://example.com">
                    @error('website')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Address -->
                <div class="col-span-12">
                    <label for="address" class="form-label">Address</label>
                    <textarea class="form-control w-full @error('address') border-danger @enderror" 
                              id="address" name="address" rows="2" placeholder="Enter full address">{{ old('address') }}</textarea>
                    @error('address')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Latitude/Longitude -->
                <div class="col-span-12 md:col-span-6">
                    <label for="latitude" class="form-label">Latitude</label>
                    <input type="text" class="form-control w-full @error('latitude') border-danger @enderror" 
                           id="latitude" name="latitude" value="{{ old('latitude') }}" placeholder="e.g. 28.6139">
                    @error('latitude')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-span-12 md:col-span-6">
                    <label for="longitude" class="form-label">Longitude</label>
                    <input type="text" class="form-control w-full @error('longitude') border-danger @enderror" 
                           id="longitude" name="longitude" value="{{ old('longitude') }}" placeholder="e.g. 77.2090">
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
                <div class="col-span-12 md:col-span-6">
                    <label for="featured_image" class="form-label">Featured Image</label>
                    <input type="file" class="form-control w-full @error('featured_image') border-danger @enderror" 
                           id="featured_image" name="featured_image" accept="image/*">
                    <div class="text-gray-500 text-xs mt-1">Recommended: 1200x800px, max 5MB</div>
                    @error('featured_image')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Gallery Images -->
                <div class="col-span-12 md:col-span-6">
                    <label for="gallery_images" class="form-label">Gallery Images (Multiple)</label>
                    <input type="file" class="form-control w-full @error('gallery_images.*') border-danger @enderror" 
                           id="gallery_images" name="gallery_images[]" accept="image/*" multiple>
                    <div class="text-gray-500 text-xs mt-1">You can select multiple images</div>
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
                              placeholder="Enter business description">{{ old('description') }}</textarea>
                    @error('description')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>
                
                <!-- Timing (Legacy) -->
                <div class="col-span-12">
                    <label for="timing" class="form-label">Business Hours (Simple Text)</label>
                    <input type="text" class="form-control w-full @error('timing') border-danger @enderror" 
                           id="timing" name="timing" value="{{ old('timing') }}" placeholder="e.g. Mon-Fri: 9AM-9PM, Sat-Sun: 10AM-8PM">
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
            
            <div class="documents-container">
                <div class="grid grid-cols-12 gap-4 mb-3 document-row">
                    <div class="col-span-12 md:col-span-3">
                        <label class="form-label">Document Type</label>
                        <select name="documents[0][type]" class="form-select w-full">
                            <option value="">Select Document Type</option>
                            @foreach($documentTypes as $docType)
                                <option value="{{ $docType->slug }}">{{ $docType->name }} {{ $docType->is_mandatory ? '*' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-2">
                        <label class="form-label">Document Number</label>
                        <input type="text" name="documents[0][number]" class="form-control w-full" placeholder="Document Number">
                    </div>
                    <div class="col-span-12 md:col-span-2">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="documents[0][expiry_date]" class="form-control w-full">
                    </div>
                    <div class="col-span-12 md:col-span-3">
                        <label class="form-label">Upload File</label>
                        <input type="file" name="documents[0][file]" class="form-control w-full" accept=".pdf,.jpg,.jpeg,.png">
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
                @endphp
                
                @foreach($days as $index => $day)
                <div class="grid grid-cols-12 gap-3 mb-3 p-3 bg-gray-50 rounded">
                    <div class="col-span-12 md:col-span-1 font-medium">{{ $day }}</div>
                    <div class="col-span-12 md:col-span-1">
                        <label class="flex items-center">
                            <input type="checkbox" name="business_hours[{{ $index }}][is_closed]" value="1" class="form-check-input closed-checkbox" data-day="{{ $index }}">
                            <span class="ml-2">Closed</span>
                        </label>
                    </div>
                    <div class="col-span-12 md:col-span-1">
                        <label class="flex items-center">
                            <input type="checkbox" name="business_hours[{{ $index }}][is_24_hours]" value="1" class="form-check-input hours-24-checkbox" data-day="{{ $index }}">
                            <span class="ml-2">24 Hours</span>
                        </label>
                    </div>
                    <div class="col-span-12 md:col-span-2">
                        <label class="form-label text-xs">Open Time</label>
                        <input type="time" name="business_hours[{{ $index }}][open_time]" class="form-control w-full open-time" data-day="{{ $index }}">
                    </div>
                    <div class="col-span-12 md:col-span-2">
                        <label class="form-label text-xs">Close Time</label>
                        <input type="time" name="business_hours[{{ $index }}][close_time]" class="form-control w-full close-time" data-day="{{ $index }}">
                    </div>
                    <div class="col-span-12 md:col-span-2">
                        <label class="form-label text-xs">Break Start</label>
                        <input type="time" name="business_hours[{{ $index }}][break_start]" class="form-control w-full break-start" data-day="{{ $index }}">
                    </div>
                    <div class="col-span-12 md:col-span-2">
                        <label class="form-label text-xs">Break End</label>
                        <input type="time" name="business_hours[{{ $index }}][break_end]" class="form-control w-full break-end" data-day="{{ $index }}">
                    </div>
                    <input type="hidden" name="business_hours[{{ $index }}][day_of_week]" value="{{ $index }}">
                </div>
                @endforeach
            </div>

            <!-- Submit Buttons -->
            <div class="mt-5 text-right">
                <a href="{{ route('nearby.businesses.index') }}" class="btn btn-outline-secondary w-24 mr-2">Cancel</a>
                <button type="submit" class="btn btn-primary w-24">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Auto-generate slug from name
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
    
    // Load subcategories based on category selection
    $('#category_id').on('change', function() {
        let categoryId = $(this).val();
        let subcategorySelect = $('#subcategory_id');
        
        subcategorySelect.html('<option value="">Loading...</option>');
        
        if(categoryId) {
            $.ajax({
                url: '{{ route('nearby.subcategories.by-category') }}',
                type: 'GET',
                data: { category_id: categoryId },
                success: function(data) {
                    subcategorySelect.html('<option value="">Select Subcategory (Optional)</option>');
                    $.each(data, function(key, value) {
                        subcategorySelect.append('<option value="' + value.id + '">' + value.name + '</option>');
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
    let documentRowIndex = 1;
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
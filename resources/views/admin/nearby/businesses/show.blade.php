@extends('admin.layout.app')

@section('content')
<div class="intro-y flex flex-col sm:flex-row items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">
        Business Details: {{ $business->name }}
    </h2>
    <div class="w-full sm:w-auto flex mt-4 sm:mt-0">
        <a href="{{ route('nearby.businesses.edit', $business->id) }}" class="btn btn-primary shadow-md mr-2">
            <i data-feather="edit" class="w-4 h-4 mr-2"></i> Edit Business
        </a>
        <a href="{{ route('nearby.businesses.index') }}" class="btn btn-secondary shadow-md">
            <i data-feather="arrow-left" class="w-4 h-4 mr-2"></i> Back to List
        </a>
    </div>
</div>

<!-- Status Badges -->
<div class="grid grid-cols-12 gap-6 mt-5">
    <div class="col-span-12 md:col-span-3">
        <div class="box p-5">
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center">
                    <i data-feather="check-circle" class="w-5 h-5"></i>
                </div>
                <div class="ml-3">
                    <div class="text-gray-600">Approval Status</div>
                    <div class="font-medium">
                        @if($business->status == 1)
                            <span class="text-theme-9">Approved</span>
                        @elseif($business->rejected == 1)
                            <span class="text-theme-6">Rejected</span>
                        @else
                            <span class="text-yellow-600">Pending</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-span-12 md:col-span-3">
        <div class="box p-5">
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-green-100 text-green-600 flex items-center justify-center">
                    <i data-feather="power" class="w-5 h-5"></i>
                </div>
                <div class="ml-3">
                    <div class="text-gray-600">Active Status</div>
                    <div class="font-medium">
                        @if($business->active_status)
                            <span class="text-theme-9">Active</span>
                        @else
                            <span class="text-theme-6">Inactive</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-span-12 md:col-span-3">
        <div class="box p-5">
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-purple-100 text-purple-600 flex items-center justify-center">
                    <i data-feather="clock" class="w-5 h-5"></i>
                </div>
                <div class="ml-3">
                    <div class="text-gray-600">Open Now</div>
                    <div class="font-medium">
                        <span class="text-theme-6">-</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-span-12 md:col-span-3">
        <div class="box p-5">
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center">
                    <i data-feather="file-text" class="w-5 h-5"></i>
                </div>
                <div class="ml-3">
                    <div class="text-gray-600">Documents</div>
                    <div class="font-medium">
                        <span class="text-theme-9">{{ $business->documents->count() }}</span> Total
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-12 gap-6 mt-5">
    <!-- Business Information -->
    <div class="col-span-12 lg:col-span-8">
        <div class="intro-y box">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Business Information</h2>
                <div class="flex">
                    <a href="{{ route('nearby.businesses.edit', $business->id) }}" class="btn btn-outline-secondary btn-sm mr-2">
                        <i data-feather="edit-2" class="w-4 h-4 mr-1"></i> Edit
                    </a>
                    <a href="#" class="btn btn-outline-danger btn-sm delete-business" data-id="{{ $business->id }}" data-name="{{ $business->name }}">
                        <i data-feather="trash-2" class="w-4 h-4 mr-1"></i> Delete
                    </a>
                </div>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12 md:col-span-4">
                        @if($business->featured_image)
                            <img src="{{ $business->featured_image_url }}" alt="{{ $business->name }}"
                                 class="w-full h-48 object-cover rounded">
                        @else
                            <div class="w-full h-48 bg-gray-200 rounded flex items-center justify-center text-gray-500">
                                <i data-feather="image" class="w-12 h-12"></i>
                            </div>
                        @endif
                    </div>
                    <div class="col-span-12 md:col-span-8">
                        <table class="table table-sm">
                            <tr>
                                <th class="border-0 w-32">Business Name</th>
                                <td class="border-0 font-medium">{{ $business->name }}</td>
                            </tr>
                            <tr>
                                <th class="border-0">Slug</th>
                                <td class="border-0">{{ $business->slug }}</td>
                            </tr>
                            <tr>
                                <th class="border-0">Owner</th>
                                <td class="border-0">{{ $business->owner_name ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th class="border-0">Email</th>
                                <td class="border-0">{{ $business->email ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th class="border-0">Phone</th>
                                <td class="border-0">{{ $business->phone ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th class="border-0">Website</th>
                                <td class="border-0">
                                    @if($business->website)
                                        <a href="{{ $business->website }}" target="_blank" class="text-theme-1">{{ $business->website }}</a>
                                    @else
                                        N/A
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="col-span-12">
                        <table class="table table-sm">
                            <tr>
                                <th class="w-32">Category</th>
                                <td>
                                    <span class="px-2 py-1 bg-blue-100 text-blue-600 rounded-full">
                                        {{ $business->category?->name ?? 'N/A' }}
                                    </span>
                                    @if($business->subcategory)
                                        <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded-full ml-2">
                                            {{ $business->subcategory->name }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Neighborhood</th>
                                <td>{{ $business->neighborhood?->name ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Address</th>
                                <td>{{ $business->address ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Coordinates</th>
                                <td>
                                    @if($business->latitude && $business->longitude)
                                        <span class="font-mono">{{ $business->latitude }}, {{ $business->longitude }}</span>
                                        <a href="https://maps.google.com/?q={{ $business->latitude }},{{ $business->longitude }}"
                                           target="_blank" class="text-theme-1 ml-2">
                                            <i data-feather="map-pin" class="w-4 h-4 inline"></i> View on Map
                                        </a>
                                    @else
                                        N/A
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Business Hours</th>
                                <td>{{ $business->timing ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Description</th>
                                <td>{{ $business->description ?? 'N/A' }}</td>
                            </tr>
							<tr>
                                <th>Source</th>
                                <td>{{ $business->source ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Created</th>
                                <td>{{ $business->created_at->format('d M Y, h:i A') }}</td>
                            </tr>
                            <tr>
                                <th>Last Updated</th>
                                <td>{{ $business->updated_at->format('d M Y, h:i A') }}</td>
                            </tr>
                            @if($business->approved_at)
                            <tr>
                                <th>Approved On</th>
                                <td>{{ $business->approved_at?->format('d M Y, h:i A') }} by {{ $business->approver?->username ?? 'N/A' }}</td>
                            </tr>
                            @endif
                            @if($business->rejection_reason)
                            <tr>
                                <th>Rejection Reason</th>
                                <td class="text-theme-6">{{ $business->rejection_reason }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gallery Images -->
        @if($business->galleryImages->count() > 0)
        <div class="intro-y box mt-5">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Gallery Images ({{ $business->galleryImages->count() }})</h2>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
                    @foreach($business->galleryImages as $image)
                    <div class="relative group">
                        <img src="{{ $image->image_url }}" class="w-full h-24 object-cover rounded cursor-pointer zoom-image">
                        <div class="absolute inset-0 bg-black bg-opacity-50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center rounded">
                            <a href="{{ $image->image_url }}" target="_blank" class="text-white">
                                <i data-feather="external-link" class="w-5 h-5"></i>
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        <!-- Menu/Rates/Tariff/Others -->
        @php
            $attachments = $business->documents->filter(function($doc) {
                return in_array(strtolower($doc->document_type), ['menu', 'rates', 'tariff', 'others']);
            });
        @endphp
        
        @if($attachments->count() > 0)
        <div class="intro-y box mt-5">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Menu / Rates / Tariff / Others ({{ $attachments->count() }})</h2>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
                    @foreach($attachments as $file)
                    <a href="{{ $file->document_url }}" target="_blank" class="relative group border rounded p-2 cursor-pointer hover:shadow-lg transition-shadow">
                        @php
                            $ext = strtolower(pathinfo($file->document_file, PATHINFO_EXTENSION));
                            $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif']);
                        @endphp
                        
                        @if($isImage)
                            <img src="{{ $file->document_url }}" class="w-full h-24 object-cover rounded">
                        @else
                            <div class="w-full h-24 bg-gray-100 rounded flex flex-col items-center justify-center">
                                <i data-feather="file-text" class="w-8 h-8 text-red-500 mb-1"></i>
                                <span class="text-xs text-gray-600 uppercase">{{ $ext }}</span>
                            </div>
                        @endif
                        
                        <div class="mt-2">
                            <div class="text-xs font-medium truncate" title="{{ $file->document_name }}">{{ $file->document_name }}</div>
                            <div class="text-xs text-gray-500">
                                <span class="px-1 py-0.5 bg-blue-100 text-blue-600 rounded">{{ ucfirst(strtolower($file->document_type)) }}</span>
                            </div>
                        </div>
                        
                        <div class="absolute inset-0 bg-black bg-opacity-50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center rounded">
                            <i data-feather="external-link" class="w-5 h-5 text-white"></i>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        <!-- Menu Section -->
        @if(method_exists($business, 'menuCategories') && method_exists($business, 'menuItems'))
        @if(($business->menuCategories && $business->menuCategories->count() > 0) || ($business->menuItems && $business->menuItems->count() > 0))
        <div class="intro-y box mt-5">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Menu ({{ $business->menuItems ? $business->menuItems->count() : 0 }} items)</h2>
            </div>
            <div class="p-5">
                @forelse($business->menuCategories as $category)
                    @if($category->menuItems->count() > 0)
                        <div class="mb-6">
                            <h3 class="font-medium text-base mb-3 flex items-center">
                                @if($category->icon_url)
                                    <img src="{{ $category->icon_url }}" class="w-6 h-6 mr-2">
                                @endif
                                {{ $category->name }}
                                @if($category->description)
                                    <span class="text-xs text-gray-500 ml-2">{{ $category->description }}</span>
                                @endif
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach($category->menuItems as $item)
                                    <div class="border rounded p-3 flex">
                                        @if($item->menu_image_url)
                                            <img src="{{ $item->menu_image_url }}" class="w-16 h-16 object-cover rounded mr-3">
                                        @endif
                                        <div class="flex-1">
                                            <div class="flex justify-between">
                                                <h4 class="font-medium">
                                                    {{ $item->name }}
                                                    @if($item->is_popular)
                                                        <span class="ml-1 text-xs bg-yellow-100 text-yellow-600 px-1 rounded">Popular</span>
                                                    @endif
                                                </h4>
                                                <div>
                                                    @if($item->has_discount)
                                                        <span class="text-gray-400 line-through text-xs mr-1">{{ $item->formatted_price }}</span>
                                                        <span class="font-medium text-theme-9">{{ $item->formatted_final_price }}</span>
                                                    @else
                                                        <span class="font-medium">{{ $item->formatted_price }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                            @if($item->description)
                                                <p class="text-xs text-gray-600 mt-1">{{ $item->description }}</p>
                                            @endif
                                            <div class="flex items-center mt-1 text-xs">
                                                @if($item->is_vegetarian)
                                                    <span class="text-green-600 mr-2">🌱 Veg</span>
                                                @endif
                                                @if($item->is_spicy)
                                                    <span class="text-red-600">🌶️ Spicy</span>
                                                @endif
                                                @if($item->preparation_time)
                                                    <span class="text-gray-500 ml-2">{{ $item->preparation_time }} mins</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @empty
                    <p class="text-gray-500 text-center py-4">No menu items added yet</p>
                @endforelse
            </div>
        </div>
        @endif
        @endif

        <!-- Rates Section -->
        @if(method_exists($business, 'rates'))
        @if($business->rates && $business->rates->count() > 0)
        <div class="intro-y box mt-5">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Rates & Pricing</h2>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($business->rates as $rate)
                        <div class="border rounded p-4">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="font-medium">{{ $rate->name }}</h3>
                                    <span class="text-xs px-2 py-1 bg-blue-100 text-blue-600 rounded-full">
                                        {{ $rate->rate_type_label }}
                                    </span>
                                </div>
                                <div class="text-right">
                                    <div class="font-medium text-lg">{{ $rate->formatted_amount }}</div>
                                    @if($rate->is_negotiable)
                                        <span class="text-xs text-green-600">Negotiable</span>
                                    @endif
                                </div>
                            </div>
                            @if($rate->description)
                                <p class="text-sm text-gray-600 mt-2">{{ $rate->description }}</p>
                            @endif
                            @if($rate->duration_text)
                                <div class="mt-2 text-xs text-gray-500">
                                    <i data-feather="clock" class="w-3 h-3 inline mr-1"></i>
                                    {{ $rate->duration_text }}
                                </div>
                            @endif
                            @if($rate->tax_percentage > 0 || $rate->service_fee > 0)
                                <div class="mt-2 border-t pt-2 text-xs">
                                    @if($rate->tax_percentage > 0)
                                        <div class="flex justify-between">
                                            <span>Tax ({{ $rate->tax_percentage }}%)</span>
                                            <span>{{ $rate->currency }} {{ number_format($rate->tax_amount, 2) }}</span>
                                        </div>
                                    @endif
                                    @if($rate->service_fee > 0)
                                        <div class="flex justify-between">
                                            <span>Service Fee</span>
                                            <span>{{ $rate->currency }} {{ number_format($rate->service_fee, 2) }}</span>
                                        </div>
                                    @endif
                                    <div class="flex justify-between font-medium mt-1">
                                        <span>Total</span>
                                        <span>{{ $rate->formatted_total }}</span>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
        @endif

        <!-- Offers -->
        <div class="intro-y box mt-5">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Offers ({{ $business->offers->count() }})</h2>
                <button type="button" class="btn btn-primary btn-sm" onclick="cash('#add-offer-modal').modal('show')">
                    <i data-feather="plus-circle" class="w-4 h-4 mr-1"></i> Add New Offer
                </button>
            </div>
            <div class="p-5">
                @if($business->offers->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($business->offers as $offer)
                    <div class="border rounded p-4 @if($offer->featured) border-yellow-400 @endif">
                        <div class="flex justify-between items-start">
                            <div class="flex">
                                @if($offer->image_url)
                                    <img src="{{ $offer->image_url }}" class="w-12 h-12 object-cover rounded mr-3 cursor-pointer hover:opacity-80 transition-opacity" alt="{{ $offer->title }}" onclick='viewOfferImages(@json($offer->images->pluck("image_url")->toArray() ?: [$offer->image_url]), "{{ $offer->title }}")'>
                                @elseif($offer->images && $offer->images->count() > 0)
                                    <img src="{{ $offer->images->first()->image_url }}" class="w-12 h-12 object-cover rounded mr-3 cursor-pointer hover:opacity-80 transition-opacity" alt="{{ $offer->title }}" onclick='viewOfferImages(@json($offer->images->pluck("image_url")->toArray()), "{{ $offer->title }}")'>
                                @else
                                    <div class="w-12 h-12 bg-gray-200 rounded mr-3 flex items-center justify-center">
                                        <i data-feather="image" class="w-6 h-6 text-gray-400"></i>
                                    </div>
                                @endif
                                <div>
                                    <h3 class="font-medium flex items-center">
                                        {{ $offer->title }}
                                        @if($offer->featured)
                                            <span class="ml-2 text-xs bg-yellow-100 text-yellow-600 px-1 rounded">Featured</span>
                                        @endif
                                    </h3>
                                    @if($offer->offer_code)
                                        <span class="text-xs bg-gray-100 px-2 py-1 rounded">Code: {{ $offer->offer_code }}</span>
                                    @endif
                                </div>
                            </div>
                            @if($offer->status)
                                <span class="px-2 py-1 bg-green-100 text-green-600 rounded-full text-xs">Active</span>
                            @else
                                <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded-full text-xs">Inactive</span>
                            @endif
                        </div>
                        <p class="text-sm text-gray-600 mt-2">{{ $offer->description }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="px-2 py-1 bg-green-100 text-green-600 rounded-full text-xs">
                                {{ $offer->discount_display }}
                            </span>
                            @if($offer->valid_from && $offer->valid_to)
                                <span class="px-2 py-1 bg-blue-100 text-blue-600 rounded-full text-xs">
                                    {{ $offer->valid_from?->format('d M') }} - {{ $offer->valid_to?->format('d M') }}
                                </span>
                            @endif
                            @if($offer->min_order_value)
                                <span class="px-2 py-1 bg-purple-100 text-purple-600 rounded-full text-xs">
                                    Min: {{ $offer->currency }} {{ number_format($offer->min_order_value, 2) }}
                                </span>
                            @endif
                            @if($offer->usage_limit)
                                <span class="px-2 py-1 bg-orange-100 text-orange-600 rounded-full text-xs">
                                    Used: {{ $offer->used_count }}/{{ $offer->usage_limit }}
                                </span>
                            @endif
                        </div>
                        @if($offer->terms_conditions)
                            <div class="mt-2 text-xs text-gray-500">
                                <span class="font-medium">Terms:</span> {{ $offer->terms_conditions }}
                            </div>
                        @endif
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-gray-500 text-center py-4">No offers added yet. Click "Add New Offer" to create one.</p>
                @endif
            </div>
        </div>

        <!-- Ratings & Reviews -->
        @if($business->ratings->count() > 0 || $business->reviews->count() > 0)
        <div class="intro-y box mt-5">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Ratings & Reviews</h2>
                <div class="flex items-center">
                    <span class="text-theme-9 font-medium text-lg mr-2">{{ round($business->average_rating, 1) }}</span>
                    <span class="text-gray-600">/ 5 ({{ $business->ratings->count() }} ratings)</span>
                </div>
            </div>
            <div class="p-5" style="max-height: 500px; overflow-y: auto;">
                @if($business->reviews->count() > 0)
                    @foreach($business->reviews as $review)
                    <div class="border-b last:border-0 pb-4 mb-4">
                        <div class="flex items-center mb-2">
                            @if($review->user?->userpic)
                                <img src="{{ asset('storage/' . $review->user->userpic) }}" class="w-8 h-8 rounded-full mr-2">
                            @else
                                <div class="w-8 h-8 bg-gray-200 rounded-full flex items-center justify-center mr-2">
                                    {{ strtoupper(substr($review->user?->name ?? 'U', 0, 1)) }}
                                </div>
                            @endif
                            <div>
                                <span class="font-medium">{{ $review->user?->name ?? 'Unknown User' }}</span>
                                @if($review->rating)
                                    <div class="text-xs">
                                        @for($i=1; $i<=5; $i++)
                                            @if($i <= $review->rating->rating_value)
                                                <i data-feather="star" class="w-3 h-3 inline text-theme-12 fill-current"></i>
                                            @else
                                                <i data-feather="star" class="w-3 h-3 inline text-gray-300"></i>
                                            @endif
                                        @endfor
                                    </div>
                                @endif
                            </div>
                            <span class="ml-auto text-xs text-gray-500">{{ $review->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-sm">{{ $review->review }}</p>
                    </div>
                    @endforeach
                @else
                    <p class="text-gray-500 text-center py-4">No reviews yet</p>
                @endif
            </div>
        </div>
        @endif
    </div>

    <!-- Documents Sidebar -->
    <div class="col-span-12 lg:col-span-4">
        <!-- Documents -->
        @php
            $businessDocs = $business->documents->filter(function($doc) {
                return !in_array(strtolower($doc->document_type), ['menu', 'rates', 'tariff', 'others']) && !empty($doc->document_file);
            });
        @endphp
        
        @if($businessDocs->count() > 0)
        <div class="intro-y box">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Business Documents</h2>
                <span class="text-xs bg-blue-100 text-blue-600 px-2 py-1 rounded">
                    {{ $businessDocs->count() }} Files
                </span>
            </div>
            <div class="p-5">
                @foreach($businessDocs as $doc)
                    <div class="border rounded p-4 mb-3 @if($doc->is_mandatory) border-l-4 border-l-blue-500 @endif">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="font-medium">{{ $doc->documentType->name ?? $doc->document_type }}</span>
                                @if($doc->is_mandatory)
                                    <span class="text-danger text-xs">*</span>
                                @endif
                            </div>
                            @if($doc->verified)
                                <span class="px-2 py-1 bg-green-100 text-green-600 rounded-full text-xs">Verified</span>
                            @else
                                <span class="px-2 py-1 bg-yellow-100 text-yellow-600 rounded-full text-xs">Pending</span>
                            @endif
                        </div>

                        @if($doc->document_number)
                            <div class="text-sm mt-1">Number: {{ $doc->document_number }}</div>
                        @endif

                        @if($doc->expiry_date)
                            <div class="text-sm mt-1">
                                Expires: {{ $doc->expiry_date?->format('d M Y') }}
                                @if($doc->is_expired)
                                    <span class="text-danger text-xs ml-2">(Expired)</span>
                                @elseif($doc->days_until_expiry <= 30)
                                    <span class="text-warning text-xs ml-2">({{ $doc->days_until_expiry }} days left)</span>
                                @endif
                            </div>
                        @endif

                        <div class="mt-2">
                            <a href="{{ $doc->document_url }}" target="_blank" class="btn btn-outline-secondary btn-sm w-full">
                                <i data-feather="eye" class="w-4 h-4 mr-2"></i> View Document
                                @if($doc->file_size_formatted)
                                    <span class="text-xs ml-1">({{ $doc->file_size_formatted }})</span>
                                @endif
                            </a>
                        </div>

                        @if($doc->verified_by)
                            <div class="text-xs text-gray-500 mt-2">
                                Verified by: {{ $doc->verifier?->username ?? 'N/A' }}
                                on {{ $doc->verified_at?->format('d M Y') }}
                            </div>
                        @endif

                        @if($doc->notes)
                            <div class="text-xs text-gray-500 mt-1">
                                Note: {{ $doc->notes }}
                            </div>
                        @endif
                    </div>
                @endforeach

                <a href="{{ route('nearby.businesses.documents', $business->id) }}" class="btn btn-primary w-full mt-3">
                    <i data-feather="upload" class="w-4 h-4 mr-2"></i> Manage Documents
                </a>
            </div>
        </div>
        @endif



        <!-- Business Hours Detail -->
        <div class="intro-y box mt-5">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Business Hours</h2>
            </div>
            <div class="p-5">
                @if($business->businessHours->count() > 0)
                    @php
                        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    @endphp
                    @foreach($business->businessHours as $hour)
                        <div class="flex justify-between items-center py-2 border-b last:border-0">
                            <div class="flex items-center">
                                <span class="font-medium w-24">{{ $days[$hour->day_of_week] }}</span>
                                @if($hour->is_today)
                                    <span class="text-xs bg-blue-100 text-blue-600 px-2 py-0.5 rounded ml-2">Today</span>
                                @endif
                            </div>
                            <div class="text-right">
                                @if($hour->is_closed)
                                    <span class="text-gray-500">Closed</span>
                                @elseif($hour->is_24_hours)
                                    <span class="text-theme-9">Open 24 Hours</span>
                                @else
                                    <div>
                                        <span>{{ $hour->open_time?->format('g:i A') }} - {{ $hour->close_time?->format('g:i A') }}</span>
                                        @if($hour->break_start && $hour->break_end)
                                            <div class="text-xs text-gray-500">
                                                Break: {{ $hour->break_start?->format('g:i A') }} - {{ $hour->break_end?->format('g:i A') }}
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @if($business->specialHours && $business->specialHours->count() > 0)
                        <div class="mt-4 pt-3 border-t">
                            <h3 class="font-medium text-sm mb-2">Special Hours</h3>
                            @foreach($business->specialHours as $special)
                                <div class="flex justify-between items-center py-1 text-sm">
                                    <span>{{ $special->date?->format('d M Y') }}</span>
                                    <span>
                                        @if($special->is_closed)
                                            Closed
                                        @else
                                            {{ $special->open_time?->format('g:i A') }} - {{ $special->close_time?->format('g:i A') }}
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @else
                    <p class="text-gray-500 text-center py-2">{{ $business->timing ?? 'No hours set' }}</p>
                @endif

                <a href="{{ route('nearby.businesses.hours', $business->id) }}" class="btn btn-outline-secondary w-full mt-3">
                    <i data-feather="clock" class="w-4 h-4 mr-2"></i> Edit Hours
                </a>
            </div>
        </div>

        <!-- Tariffs Section -->
        @if(method_exists($business, 'tariffs'))
        @if($business->tariffs && $business->tariffs->count() > 0)
        <div class="intro-y box mt-5">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Pricing Tariffs</h2>
                <span class="text-xs bg-blue-100 text-blue-600 px-2 py-1 rounded">
                    {{ $business->activeTariffs ? $business->activeTariffs->count() : 0 }} Active
                </span>
            </div>
            <div class="p-5">
                @foreach($business->tariffs as $tariff)
                    <div class="border rounded p-3 mb-3 @if($tariff->is_active) border-green-200 bg-green-50 @endif">
                        <div class="flex justify-between">
                            <h3 class="font-medium">{{ $tariff->name }}</h3>
                            @if($tariff->is_active)
                                <span class="text-xs bg-green-100 text-green-600 px-2 py-0.5 rounded">Active</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-600 mt-1">{{ $tariff->description }}</p>
                        <div class="text-xs text-gray-500 mt-2">
                            <div>Type: {{ ucfirst($tariff->tariff_type) }}</div>
                            <div>Applies to: {{ ucfirst($tariff->applies_to) }}</div>
                            <div>{{ $tariff->validity_period }}</div>
                            @if($tariff->applicable_days_text != 'All days')
                                <div>Days: {{ $tariff->applicable_days_text }}</div>
                            @endif
                            @if($tariff->time_range != 'All day')
                                <div>Time: {{ $tariff->time_range }}</div>
                            @endif
                        </div>

                        @if($tariff->slabs->count() > 0)
                            <div class="mt-2 border-t pt-2">
                                <h4 class="text-xs font-medium mb-1">Pricing Slabs:</h4>
                                @foreach($tariff->slabs as $slab)
                                    <div class="flex justify-between text-xs">
                                        <span>{{ $slab->range_display }}</span>
                                        <span>{{ $slab->rate_display }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        @endif
        @endif

        <!-- Quick Stats -->
        <div class="intro-y box mt-5">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Quick Stats</h2>
            </div>
            <div class="p-5">
                <div class="flex justify-between items-center mb-3">
                    <span class="text-gray-600">Total Ratings</span>
                    <span class="font-medium">{{ $business->ratings->count() }}</span>
                </div>
                <div class="flex justify-between items-center mb-3">
                    <span class="text-gray-600">Total Reviews</span>
                    <span class="font-medium">{{ $business->reviews->count() }}</span>
                </div>
                <div class="flex justify-between items-center mb-3">
                    <span class="text-gray-600">Total Offers</span>
                    <span class="font-medium">{{ $business->offers->count() }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-gray-600">Gallery Images</span>
                    <span class="font-medium">{{ $business->galleryImages->count() }}</span>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="intro-y box mt-5">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                <h2 class="font-medium text-base mr-auto">Quick Actions</h2>
            </div>
            <div class="p-5">
                <a href="{{ route('nearby.businesses.edit', $business->id) }}" class="btn btn-primary w-full mb-2">
                    <i data-feather="edit" class="w-4 h-4 mr-2"></i> Edit Business
                </a>
                <a href="{{ route('nearby.businesses.documents', $business->id) }}" class="btn btn-outline-primary w-full mb-2">
                    <i data-feather="file-text" class="w-4 h-4 mr-2"></i> Manage Documents
                </a>
                <a href="#" class="btn btn-outline-primary w-full mb-2" onclick="cash('#add-hours-modal').modal('show')">
                    <i data-feather="clock" class="w-4 h-4 mr-2"></i> Manage Hours
                </a>
                <a href="#" class="btn btn-warning w-full mb-2 toggle-active" data-id="{{ $business->id }}" data-name="{{ $business->name }}" data-current="{{ $business->active_status }}">
                    <i data-feather="power" class="w-4 h-4 mr-2"></i>
                    {{ $business->active_status ? 'Deactivate' : 'Activate' }} Business
                </a>
                <a href="#" class="btn btn-danger w-full delete-business" data-id="{{ $business->id }}" data-name="{{ $business->name }}">
                    <i data-feather="trash-2" class="w-4 h-4 mr-2"></i> Delete Business
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Add Offer Modal -->
<div id="add-offer-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('nearby.offers.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="business_id" value="{{ $business->id }}">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Add New Offer</h2>
                    <button type="button" data-dismiss="modal" class="btn btn-sm">×</button>
                </div>
                <div class="modal-body grid grid-cols-12 gap-4">
                    @if($errors->any())
                    <div class="col-span-12">
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    @endif
                    <div class="col-span-12">
                        <label class="form-label">Title *</label>
                        <input type="text" name="title" class="form-control" value="{{ old('title') }}" required>
                    </div>
                    <div class="col-span-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2">{{ old('description') }}</textarea>
                    </div>
                    <div class="col-span-6">
                        <label class="form-label">Discount Type *</label>
                        <select name="discount_type" class="form-control" required>
                            <option value="percentage" {{ old('discount_type') == 'percentage' ? 'selected' : '' }}>Percentage</option>
                            <option value="fixed" {{ old('discount_type') == 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                            <option value="bogo" {{ old('discount_type') == 'bogo' ? 'selected' : '' }}>BOGO</option>
                        </select>
                    </div>
                    <div class="col-span-6">
                        <label class="form-label">Discount Value *</label>
                        <input type="number" name="discount_value" class="form-control" step="0.01" value="{{ old('discount_value') }}" required>
                    </div>
                    <div class="col-span-6">
                        <label class="form-label">Valid From</label>
                        <input type="date" name="valid_from" class="form-control" value="{{ old('valid_from') }}">
                    </div>
                    <div class="col-span-6">
                        <label class="form-label">Valid To</label>
                        <input type="date" name="valid_to" class="form-control" value="{{ old('valid_to') }}">
                    </div>
                    <div class="col-span-12">
                        <label class="form-label">Offer Images (Multiple)</label>
                        <input type="file" name="images[]" class="form-control" multiple accept="image/*">
                        <small class="text-gray-500">You can select multiple images</small>
                    </div>
                    <div class="col-span-6">
                        <label class="flex items-center">
                            <input type="checkbox" name="featured" value="1" class="form-check-input" {{ old('featured') ? 'checked' : '' }}>
                            <span class="ml-2">Featured</span>
                        </label>
                    </div>
                    <div class="col-span-6">
                        <label class="flex items-center">
                            <input type="checkbox" name="status" value="1" checked class="form-check-input" {{ old('status', '1') ? 'checked' : '' }}>
                            <span class="ml-2">Active</span>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" data-dismiss="modal" class="btn btn-outline-secondary w-20 mr-1">Cancel</button>
                    <button type="submit" class="btn btn-primary w-20">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Business Hours Modal -->
<div id="add-hours-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="#" onsubmit="alert('Business hours functionality coming soon!'); return false;">
                @csrf
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Set Business Hours</h2>
                    <button type="button" data-dismiss="modal" class="btn btn-sm">×</button>
                </div>
                <div class="modal-body">
                    @php
                        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    @endphp
                    @foreach($days as $index => $day)
                        <div class="border rounded p-3 mb-3">
                            <div class="flex items-center justify-between mb-2">
                                <label class="font-medium">{{ $day }}</label>
                                <label class="flex items-center">
                                    <input type="checkbox" name="days[{{ $index }}][is_closed]" value="1" class="form-check-input day-closed" data-day="{{ $index }}">
                                    <span class="ml-2">Closed</span>
                                </label>
                            </div>
                            <input type="hidden" name="days[{{ $index }}][day_of_week]" value="{{ $index }}">
                            <div class="grid grid-cols-2 gap-3 day-times" id="day-times-{{ $index }}">
                                <div>
                                    <label class="form-label text-xs">Open Time</label>
                                    <input type="time" name="days[{{ $index }}][open_time]" class="form-control">
                                </div>
                                <div>
                                    <label class="form-label text-xs">Close Time</label>
                                    <input type="time" name="days[{{ $index }}][close_time]" class="form-control">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="modal-footer">
                    <button type="button" data-dismiss="modal" class="btn btn-outline-secondary w-20 mr-1">Cancel</button>
                    <button type="submit" class="btn btn-primary w-20">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div id="delete-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="font-medium text-base mr-auto">Confirm Delete</h2>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <span id="delete-business-name" class="font-medium"></span>?</p>
                <p class="text-red-600 mt-2 text-sm">This action cannot be undone. All associated data will be permanently deleted.</p>
            </div>
            <div class="modal-footer">
                <button type="button" data-dismiss="modal" class="btn btn-outline-secondary w-20 mr-1">Cancel</button>
                <form method="POST" action="" id="delete-form" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger w-20">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Toggle Active Modal -->
<div id="toggle-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="font-medium text-base mr-auto" id="toggle-modal-title">Toggle Status</h2>
            </div>
            <div class="modal-body">
                <p id="toggle-modal-message"></p>
            </div>
            <div class="modal-footer">
                <button type="button" data-dismiss="modal" class="btn btn-outline-secondary w-20 mr-1">Cancel</button>
                <form method="POST" action="" id="toggle-form" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-warning w-20" id="toggle-modal-btn">Confirm</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Offer Image View Modal -->
<div id="offer-image-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="font-medium text-base mr-auto" id="offer-image-title">Offer Images</h2>
                <button type="button" data-dismiss="modal" class="btn btn-sm">×</button>
            </div>
            <div class="modal-body" style="position: relative; min-height: 400px; display: flex; align-items: center; justify-content: center;">
                <img id="offer-image-full" src="" alt="" style="max-width: 100%; max-height: 70vh; height: auto; width: auto; display: block; margin: 0 auto;">
                
                <!-- Navigation Arrows -->
                <button id="prev-image" class="btn btn-primary" style="position: absolute; left: 20px; top: 50%; transform: translateY(-50%); display: none; z-index: 10;">
                    <i data-feather="chevron-left" class="w-6 h-6"></i>
                </button>
                <button id="next-image" class="btn btn-primary" style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%); display: none; z-index: 10;">
                    <i data-feather="chevron-right" class="w-6 h-6"></i>
                </button>
            </div>
            <div class="modal-footer" style="justify-content: center;">
                <!-- Image Counter -->
                <div id="image-counter" class="text-sm text-gray-600" style="display: none; margin-right: auto;">
                    <span id="current-image-num">1</span> / <span id="total-images">1</span>
                </div>
                <button type="button" data-dismiss="modal" class="btn btn-outline-secondary">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let offerImages = [];
    let currentImageIndex = 0;

    // View offer images in modal
    function viewOfferImages(images, title) {
        offerImages = images;
        currentImageIndex = 0;
        
        $('#offer-image-title').text(title);
        
        if (offerImages.length > 0) {
            showImage(0);
            
            // Show/hide navigation based on number of images
            if (offerImages.length > 1) {
                $('#prev-image').show();
                $('#next-image').show();
                $('#image-counter').show();
                $('#total-images').text(offerImages.length);
            } else {
                $('#prev-image').hide();
                $('#next-image').hide();
                $('#image-counter').hide();
            }
            
            cash('#offer-image-modal').modal('show');
            
            // Reinitialize feather icons
            setTimeout(function() {
                feather.replace();
            }, 100);
        }
    }
    
    function showImage(index) {
        if (index < 0) index = offerImages.length - 1;
        if (index >= offerImages.length) index = 0;
        
        currentImageIndex = index;
        $('#offer-image-full').attr('src', offerImages[index]);
        $('#current-image-num').text(index + 1);
        
        // Update button states
        if (offerImages.length > 1) {
            $('#prev-image').prop('disabled', false);
            $('#next-image').prop('disabled', false);
        }
    }
    
    // Navigation handlers
    $('#prev-image').on('click', function() {
        showImage(currentImageIndex - 1);
    });
    
    $('#next-image').on('click', function() {
        showImage(currentImageIndex + 1);
    });
    
    // Keyboard navigation
    $(document).on('keydown', function(e) {
        if ($('#offer-image-modal').hasClass('show')) {
            if (e.key === 'ArrowLeft') {
                showImage(currentImageIndex - 1);
            } else if (e.key === 'ArrowRight') {
                showImage(currentImageIndex + 1);
            } else if (e.key === 'Escape') {
                cash('#offer-image-modal').modal('hide');
            }
        }
    });

    // Delete business
    $('.delete-business').on('click', function(e) {
        e.preventDefault();
        let id = $(this).data('id');
        let name = $(this).data('name');

        $('#delete-business-name').text(name);
        $('#delete-form').attr('action', '{{ url('admin/nearby/businesses') }}/' + id);
        cash('#delete-modal').modal('show');
    });

    // Toggle active status
    $('.toggle-active').on('click', function(e) {
        e.preventDefault();
        let id = $(this).data('id');
        let name = $(this).data('name');
        let currentStatus = $(this).data('current');
        let newStatus = currentStatus == 1 ? 'deactivate' : 'activate';

        $('#toggle-modal-title').text(newStatus === 'activate' ? 'Activate Business' : 'Deactivate Business');
        $('#toggle-modal-message').text('Are you sure you want to ' + newStatus + ' ' + name + '?');
        $('#toggle-modal-btn').text(newStatus === 'activate' ? 'Activate' : 'Deactivate');
        $('#toggle-form').attr('action', '{{ url('admin/nearby/businesses') }}/' + id + '/toggle-active');
        cash('#toggle-modal').modal('show');
    });

    // Image zoom
    $('.zoom-image').on('click', function() {
        window.open($(this).attr('src'), '_blank');
    });

    // Reopen modal if there are validation errors
    @if($errors->any())
        cash('#add-offer-modal').modal('show');
    @endif
    
    // Handle day closed checkbox
    $('.day-closed').on('change', function() {
        let day = $(this).data('day');
        let timesDiv = $('#day-times-' + day);
        if($(this).is(':checked')) {
            timesDiv.find('input').prop('disabled', true).val('');
        } else {
            timesDiv.find('input').prop('disabled', false);
        }
    });
</script>
@endpush


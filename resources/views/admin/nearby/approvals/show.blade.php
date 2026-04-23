@extends('admin.layout.app')

@section('content')
    <div class="intro-y flex flex-col sm:flex-row items-center mt-8">
        <h2 class="text-lg font-medium mr-auto">
            Business Approval Details: {{ $business->name }}
        </h2>
        <div class="w-full sm:w-auto flex mt-4 sm:mt-0">
            <a href="{{ route('nearby.approvals.index') }}" class="btn btn-secondary shadow-md mr-2">
                <i data-feather="arrow-left" class="w-4 h-4 mr-2"></i> Back to Approvals
            </a>
            <a href="{{ route('nearby.businesses.edit', $business->id) }}" class="btn btn-primary shadow-md">
                <i data-feather="edit" class="w-4 h-4 mr-2"></i> Edit Business
            </a>
        </div>
    </div>

    <div class="grid grid-cols-12 gap-6 mt-5">
        <!-- Business Information -->
        <div class="col-span-12 lg:col-span-8">
            <div class="intro-y box">
                <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                    <h2 class="font-medium text-base mr-auto">Business Information</h2>
                    <div class="flex">
                        <a href="#" class="btn btn-success mr-2 approve-btn" data-id="{{ $business->id }}">
                            <i data-feather="check-circle" class="w-4 h-4 mr-2"></i> Approve
                        </a>
                        <a href="#" class="btn btn-danger mr-2 reject-btn" data-id="{{ $business->id }}">
                            <i data-feather="x-circle" class="w-4 h-4 mr-2"></i> Reject
                        </a>
                        <a href="#" class="btn btn-outline-danger delete-btn" data-id="{{ $business->id }}" data-name="{{ $business->name }}">
                            <i data-feather="trash-2" class="w-4 h-4 mr-2"></i> Delete
                        </a>
                    </div>
                </div>
                <div class="p-5">
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-4">
                            @if ($business->featured_image)
                                <img src="{{ $business->featured_image_url ?? asset('storage/' . $business->featured_image) }}"
                                    alt="{{ $business->name }}" class="w-full h-48 object-cover rounded">
                            @else
                                <div class="w-full h-48 bg-gray-200 rounded flex items-center justify-center text-gray-500">
                                    <i data-feather="image" class="w-12 h-12"></i>
                                </div>
                            @endif
                        </div>
                        <div class="col-span-12 md:col-span-8">
                            <table class="table">
                                <tr>
                                    <th class="border-0 w-32">Business Name</th>
                                    <td class="border-0">{{ $business->name ?? 'N/A' }}</td>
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
                                    <td class="border-0">{{ $business->website ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>

                        <div class="col-span-12">
                            <table class="table">
                                <tr>
                                    <th class="w-32">Category</th>
                                    <td>
                                        <span class="px-2 py-1 bg-blue-100 text-blue-600 rounded-full">
                                            {{ optional($business->category)->name ?? 'N/A' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Subcategory</th>
                                    <td>{{ optional($business->subcategory)->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Neighborhood</th>
                                    <td>{{ optional($business->neighborhood)->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Address</th>
                                    <td>{{ $business->address ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Coordinates</th>
                                    <td>
                                        @if ($business->latitude && $business->longitude)
                                            {{ $business->latitude }}, {{ $business->longitude }}
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Timing</th>
                                    <td>{{ $business->timing ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Description</th>
                                    <td>{{ $business->description ?? 'N/A' }}</td>
                                </tr><tr>
                                    <th>Source</th>
                                    <td>{{ $business->source ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Submitted On</th>
                                    <td>{{ $business->created_at ? $business->created_at->format('d M Y, h:i A') : 'N/A' }}
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gallery Images -->
            @if ($business->galleryImages && $business->galleryImages->count() > 0)
                <div class="intro-y box mt-5">
                    <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                        <h2 class="font-medium text-base mr-auto">Gallery Images ({{ $business->galleryImages->count() }})
                        </h2>
                    </div>
                    <div class="p-5">
                        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
                            @foreach ($business->galleryImages as $image)
                                <div>
                                    <img src="{{ $image->image_url ?? asset('storage/' . $image->image_path) }}"
                                        class="w-full h-24 object-cover rounded cursor-pointer zoom-image">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Offers -->
            @if ($business->offers && $business->offers->count() > 0)
                <div class="intro-y box mt-5">
                    <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                        <h2 class="font-medium text-base mr-auto">Offers ({{ $business->offers->count() }})</h2>
                    </div>
                    <div class="p-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($business->offers as $offer)
                                <div class="border rounded p-4">
                                    <h3 class="font-medium">{{ $offer->title ?? 'N/A' }}</h3>
                                    <p class="text-sm text-gray-600 mt-1">{{ $offer->description ?? '' }}</p>
                                    <div class="mt-2">
                                        <span class="px-2 py-1 bg-green-100 text-green-600 rounded-full text-xs">
                                            {{ $offer->discount_display ?? 'N/A' }}
                                        </span>
                                        @if ($offer->valid_from && $offer->valid_to)
                                            <span class="text-xs text-gray-500 ml-2">
                                                {{ $offer->valid_from->format('d M') }} -
                                                {{ $offer->valid_to->format('d M') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Location Map -->
            @if ($business->latitude && $business->longitude && $business->neighborhood)
                <div class="intro-y box mt-5">
                    <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                        <h2 class="font-medium text-base mr-auto">Location Map</h2>
                    </div>
                    <div class="p-5">
                        <div id="map" style="height: 400px; width: 100%;"></div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Documents Sidebar -->
        <div class="col-span-12 lg:col-span-4">
            <div class="intro-y box">
                <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200">
                    <h2 class="font-medium text-base mr-auto">Verification Documents</h2>
                </div>
                <div class="p-5">
                    @if ($business->documents && $business->documents->count() > 0)
                        @foreach ($business->documents as $document)
                            <div class="border rounded p-4 mb-3">
                                <div class="flex items-center justify-between">
                                    <span class="font-medium uppercase">{{ $document->document_type ?? 'N/A' }}</span>
                                    @if ($document->verified)
                                        <span
                                            class="px-2 py-1 bg-green-100 text-green-600 rounded-full text-xs">Verified</span>
                                    @else
                                        <span
                                            class="px-2 py-1 bg-yellow-100 text-yellow-600 rounded-full text-xs">Pending</span>
                                    @endif
                                </div>
                                @if ($document->document_number)
                                    <div class="text-sm mt-1">Number: {{ $document->document_number }}</div>
                                @endif
                                <div class="mt-2">
                                    <a href="{{ $document->document_url ?? asset('storage/' . $document->document_file) }}"
                                        target="_blank" class="btn btn-outline-secondary btn-sm w-full">
                                        <i data-feather="eye" class="w-4 h-4 mr-2"></i> View Document
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <p class="text-gray-500 text-center py-4">No documents uploaded</p>
                    @endif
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
                    <a href="#" class="btn btn-success w-full mb-2 approve-btn" data-id="{{ $business->id }}">
                        <i data-feather="check-circle" class="w-4 h-4 mr-2"></i> Approve Business
                    </a>
                    <a href="#" class="btn btn-danger w-full mb-2 reject-btn" data-id="{{ $business->id }}">
                        <i data-feather="x-circle" class="w-4 h-4 mr-2"></i> Reject Business
                    </a>
                    <a href="#" class="btn btn-outline-danger w-full delete-btn" data-id="{{ $business->id }}" data-name="{{ $business->name }}">
                        <i data-feather="trash-2" class="w-4 h-4 mr-2"></i> Delete Business
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Approve Modal -->
    <div id="approve-modal" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Confirm Approval</h2>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to approve <span class="font-medium">{{ $business->name }}</span>?</p>
                    <p class="text-gray-600 mt-2 text-sm">This will make the business live immediately and notify the
                        owner.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" data-dismiss="modal"
                        class="btn btn-outline-secondary w-20 mr-1">Cancel</button>
                    <form method="POST" action="{{ route('nearby.approvals.approve', $business->id) }}" class="inline">
                        @csrf
                        <button type="submit" class="btn btn-success w-20">Approve</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Reject Modal -->
    <div id="reject-modal" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Reject Business</h2>
                </div>
                <form method="POST" action="{{ route('nearby.approvals.reject', $business->id) }}">
                    @csrf
                    <div class="modal-body">
                        <p>Reject <span class="font-medium">{{ $business->name }}</span></p>
                        <div class="mt-3">
                            <label for="rejection_reason" class="form-label">Rejection Reason <span
                                    class="text-danger">*</span></label>
                            <textarea class="form-control w-full" id="rejection_reason" name="rejection_reason" rows="3" required
                                placeholder="Please provide reason for rejection..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" data-dismiss="modal"
                            class="btn btn-outline-secondary w-20 mr-1">Cancel</button>
                        <button type="submit" class="btn btn-danger w-20">Reject</button>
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
                    <p class="text-red-600 mt-2 text-sm font-medium">This action cannot be undone. All associated data will be permanently deleted.</p>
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
@endsection

@push('scripts')
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDKMOSZd7payThjGKvQDXqf45r9exzlhB8"></script>
    <script>
        $('.approve-btn').on('click', function(e) {
            e.preventDefault();
            cash('#approve-modal').modal('show');
        });

        $('.reject-btn').on('click', function(e) {
            e.preventDefault();
            cash('#reject-modal').modal('show');
        });

        // Delete business
        $('.delete-btn').on('click', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            let name = $(this).data('name');

            $('#delete-business-name').text(name);
            $('#delete-form').attr('action', '{{ url('admin/nearby/businesses') }}/' + id);
            cash('#delete-modal').modal('show');
        });

        // Image zoom functionality
        $('.zoom-image').on('click', function() {
            window.open($(this).attr('src'), '_blank');
        });

        @if (
            $business->latitude &&
                $business->longitude &&
                $business->neighborhood &&
                $business->neighborhood->latitude &&
                $business->neighborhood->longitude)
            function initMap() {
                const neighborhoodLat = {{ $business->neighborhood->latitude }};
                const neighborhoodLng = {{ $business->neighborhood->longitude }};
                const businessLat = {{ $business->latitude }};
                const businessLng = {{ $business->longitude }};
                const primaryRadius = {{ $business->neighborhood->primary_radius ?? 1 }};

                const map = new google.maps.Map(document.getElementById('map'), {
                    center: {
                        lat: neighborhoodLat,
                        lng: neighborhoodLng
                    },
                    zoom: 13,
                    mapTypeId: 'roadmap'
                });

                new google.maps.Marker({
                    position: {
                        lat: neighborhoodLat,
                        lng: neighborhoodLng
                    },
                    map: map,
                    title: '{{ addslashes($business->neighborhood->name) }}',
                    icon: 'http://maps.google.com/mapfiles/ms/icons/blue-dot.png'
                });

                new google.maps.Marker({
                    position: {
                        lat: businessLat,
                        lng: businessLng
                    },
                    map: map,
                    title: '{{ addslashes($business->name) }}',
                    icon: 'http://maps.google.com/mapfiles/ms/icons/red-dot.png'
                });

                const circle = new google.maps.Circle({
                    map: map,
                    center: {
                        lat: neighborhoodLat,
                        lng: neighborhoodLng
                    },
                    radius: primaryRadius * 1000,
                    fillColor: '#4285F4',
                    fillOpacity: 0.15,
                    strokeColor: '#4285F4',
                    strokeOpacity: 0.8,
                    strokeWeight: 2
                });

                const bounds = new google.maps.LatLngBounds();
                bounds.union(circle.getBounds());
                bounds.extend({
                    lat: businessLat,
                    lng: businessLng
                });
                map.fitBounds(bounds);
            }

            if (typeof google !== 'undefined') {
                initMap();
            }
        @endif
    </script>
@endpush

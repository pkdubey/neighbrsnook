<div class="table-responsive">
    <table class="table table-report min-w-[1800px] lg:min-w-full">
        <thead>
            <tr>
                <th class="whitespace-nowrap px-3 py-3">ID</th>
                <th class="whitespace-nowrap px-3 py-3 sticky left-0 bg-white z-10" style="max-width: 250px;">Business</th>
                <th class="whitespace-nowrap px-3 py-3">Owner</th>
                <th class="whitespace-nowrap px-3 py-3">Category</th>
                <th class="whitespace-nowrap px-3 py-3">Neighborhood</th>
                <th class="whitespace-nowrap px-3 py-3">Status</th>
                <th class="whitespace-nowrap px-3 py-3">Active</th>
                <th class="whitespace-nowrap px-3 py-3">Rating</th>
                <th class="whitespace-nowrap px-3 py-3">Type</th>
                <th class="whitespace-nowrap px-3 py-3">Created</th>
                <th class="whitespace-nowrap px-3 py-3">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($businesses as $business)
                <tr class="intro-x hover:bg-gray-50">
                    <td class="px-3 py-3 text-sm">{{ $business->id }}</td>
                    <td class="px-3 py-3 sticky left-0 bg-white z-10" style="max-width: 250px;">
                        <div class="flex items-center">
                            @if ($business->featured_image)
                                <div class="w-10 h-10 image-fit zoom-in mr-3 flex-shrink-0">
                                    <img src="{{ asset('storage/' . $business->featured_image) }}"
                                        alt="{{ $business->name }}" class="rounded-full">
                                </div>
                            @else
                                <div
                                    class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                                    <i data-feather="briefcase" class="w-5 h-5 text-gray-500"></i>
                                </div>
                            @endif
                            <div style="overflow: hidden; max-width: 180px;">
                                <a href="{{ route('nearby.businesses.show', $business->id) }}"
                                    class="font-medium text-sm hover:text-theme-1 view-business"
                                    data-id="{{ $business->id }}"
                                    style="display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"
                                    title="{{ $business->name }}">
                                    {{ $business->name }}
                                </a>
                                <div class="text-gray-600 text-xs" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $business->email ?? 'No email' }}">
                                    {{ $business->email ?? 'No email' }}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="px-3 py-3">
                        <div class="whitespace-nowrap text-sm">{{ $business->owner_name ?? 'N/A' }}</div>
                    </td>
                    <td class="px-3 py-3">
                        <span class="px-2 py-1 bg-blue-100 text-blue-600 rounded-full text-xs whitespace-nowrap">
                            {{ $business->category?->name ?? 'N/A' }}
                        </span>
                        @if ($business->subcategory)
                            <div class="text-gray-600 text-xs mt-0.5 whitespace-nowrap">
                                {{ $business->subcategory->name }}</div>
                        @endif
                    </td>
                    <td class="px-3 py-3 text-sm whitespace-nowrap">{{ $business->neighborhood?->name ?? 'N/A' }}</td>
                    <td class="px-3 py-3">
                        @if ($business->status == 1)
                            <span class="text-theme-9 text-sm whitespace-nowrap">Approved</span>
                        @elseif($business->rejected == 1)
                            <span class="text-theme-6 text-sm whitespace-nowrap">Rejected</span>
                        @else
                            <span class="text-yellow-600 text-sm whitespace-nowrap">Pending</span>
                        @endif
                    </td>
                    <td class="px-3 py-3">
                        @if ($business->active_status)
                            <span class="text-theme-9 text-sm whitespace-nowrap">Active</span>
                        @else
                            <span class="text-theme-6 text-sm whitespace-nowrap">Inactive</span>
                        @endif
                    </td>
                    <td class="px-3 py-3">
                        <div class="flex items-center justify-center min-w-[60px]">
                            @php
                                $avgRating = $business->ratings ? round($business->ratings->avg('rating_value'), 1) : 0;
                                $ratingCount = $business->ratings ? $business->ratings->count() : 0;
                            @endphp
                            <span class="font-medium text-sm mr-1">{{ number_format($avgRating, 1) }}</span>
                            <i data-feather="star" class="w-3 h-3 text-yellow-400 fill-current"></i>
                            <span class="text-xs text-gray-500 ml-1">({{ $ratingCount }})</span>
                        </div>
                    </td>
                    <td class="px-3 py-3">
                        @if ($business->created_by_type == 'admin')
                            <span
                                class="px-2 py-1 bg-purple-100 text-purple-600 rounded-full text-xs whitespace-nowrap">Admin</span>
                        @else
                            <span
                                class="px-2 py-1 bg-blue-100 text-blue-600 rounded-full text-xs whitespace-nowrap">User</span>
                        @endif
                    </td>
                    <td class="px-3 py-3">
                        <div class="text-sm whitespace-nowrap">
                            {{ $business->created_at ? $business->created_at->format('d M Y') : 'N/A' }}</div>
                        <div class="text-gray-600 text-xs whitespace-nowrap">
                            {{ $business->created_at ? $business->created_at->format('h:i A') : '' }}</div>
                    </td>
                    <td class="px-3 py-3">
                        <div class="flex gap-2 whitespace-nowrap">
                            <!-- View -->
                            <a class="flex items-center gap-1 p-1 hover:bg-blue-50 rounded text-blue-600 view-business" href="#"
                                data-id="{{ $business->id }}" title="View Details">
                                <i data-feather="eye" class="w-4 h-4"></i>
                                <span>View</span>
                            </a>

                            <!-- Edit -->
                            <a class="flex items-center gap-1 p-1 hover:bg-green-50 rounded text-green-600 quick-edit" href="#"
                                data-id="{{ $business->id }}" title="Edit Business">
                                <i data-feather="edit-2" class="w-4 h-4"></i>
                                <span>Edit</span>
                            </a>

                            <!-- Toggle Active -->
                            <a class="flex items-center gap-1 p-1 hover:bg-yellow-50 rounded text-yellow-600 toggle-active" href="#"
                                data-id="{{ $business->id }}" data-name="{{ $business->name }}"
                                data-current="{{ $business->active_status }}"
                                title="{{ $business->active_status ? 'Deactivate' : 'Activate' }}">
                                <i data-feather="power" class="w-4 h-4"></i>
                                <span>{{ $business->active_status ? 'Deactivate' : 'Activate' }}</span>
                            </a>

                            <!-- Delete -->
                            <a class="flex items-center gap-1 p-1 hover:bg-red-50 rounded text-red-600 delete-business"
                                href="#" data-id="{{ $business->id }}" data-name="{{ $business->name }}"
                                title="Delete Business">
                                <i data-feather="trash-2" class="w-4 h-4"></i>
                                <span>Delete</span>
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center py-8 text-gray-500">
                        <i data-feather="folder" class="w-12 h-12 mx-auto mb-3"></i>
                        <p class="text-lg">No businesses found</p>
                        <p class="text-sm text-gray-400 mt-1">Try adjusting your filters or create a new business</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@push('scripts')
    <script>
        $(document).ready(function() {
            // Initialize feather icons if needed
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
        });
    </script>
@endpush

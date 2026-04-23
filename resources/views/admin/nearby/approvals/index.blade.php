@extends('admin.layout.app')

@section('content')
<div class="intro-y flex flex-col sm:flex-row items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">
        Business Approval Requests
        <span class="px-2 py-1 bg-yellow-100 text-yellow-600 rounded-full text-xs ml-2">
            Pending: {{ $businesses->total() ?? 0 }}
        </span>
    </h2>
</div>

<hr class="my-5 border-gray-200">

<!-- BEGIN: HTML Table Data -->
<div class="intro-y box p-5 mt-5">
    <div class="flex flex-col sm:flex-row sm:items-end xl:items-start">
        <form id="filter-form" class="xl:flex sm:mr-auto flex-wrap" action="{{ route('nearby.approvals.index') }}" method="GET">
            <div class="sm:flex items-center sm:mr-2 mb-2">
                <label class="w-12 flex-none xl:w-auto xl:flex-initial mr-2 text-sm">City</label>
                <select name="city_id" id="city_filter" class="form-select w-full mt-2 sm:mt-0 sm:w-32">
                    <option value="">All</option>
                    @foreach($cities as $city)
                        <option value="{{ $city->id }}" {{ request('city_id') == $city->id ? 'selected' : '' }}>
                            {{ $city->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:flex items-center sm:mr-2 mb-2">
                <label class="w-12 flex-none xl:w-auto xl:flex-initial mr-2 text-sm">Neighborhood</label>
                <select name="neighborhood_id" id="neighborhood_filter" class="form-select w-full mt-2 sm:mt-0 sm:w-32">
                    <option value="">All</option>
                    @foreach($neighborhoods as $neigh)
                        <option value="{{ $neigh->id }}" 
                                data-city-id="{{ $neigh->city_id }}" 
                                {{ request('neighborhood_id') == $neigh->id ? 'selected' : '' }}
                                style="{{ request('city_id') && $neigh->city_id != request('city_id') ? 'display:none;' : '' }}">
                            {{ $neigh->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:flex items-center sm:mr-2 mb-2">
                <label class="w-12 flex-none xl:w-auto xl:flex-initial mr-2 text-sm">Category</label>
                <select name="category_id" class="form-select w-full mt-2 sm:mt-0 sm:w-32">
                    <option value="">All</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:flex items-center sm:mr-2 mb-2">
                <label class="w-12 flex-none xl:w-auto xl:flex-initial mr-2 text-sm">Search</label>
                <input type="text" name="search" class="form-control sm:w-32 mt-2 sm:mt-0" 
                       placeholder="Search..." value="{{ request('search') }}">
            </div>
            <div class="flex items-center mb-2">
                <button type="submit" class="btn btn-primary w-20 mr-2">Filter</button>
                <a href="{{ route('nearby.approvals.index') }}" class="btn btn-secondary w-20">Reset</a>
            </div>
        </form>
    </div>
    
    <!-- Bulk Actions -->
    <div class="flex items-center mt-5">
        <div class="flex items-center mr-3">
            <input type="checkbox" class="form-check-input" id="select-all">
            <label class="form-check-label ml-2" for="select-all">Select All</label>
        </div>
        <button class="btn btn-success mr-2" id="bulk-approve-btn" disabled>
            <i data-feather="check-circle" class="w-4 h-4 mr-2"></i> Approve Selected
        </button>
        <button class="btn btn-danger mr-2" id="bulk-reject-btn" disabled>
            <i data-feather="x-circle" class="w-4 h-4 mr-2"></i> Reject Selected
        </button>
        <button class="btn btn-outline-danger" id="bulk-delete-btn" disabled>
            <i data-feather="trash-2" class="w-4 h-4 mr-2"></i> Delete Selected
        </button>
    </div>
    
    <div class="overflow-x-auto mt-5" style="position: relative;">
        <style>
            .sticky-column {
                position: sticky;
                left: 0;
                background-color: white;
                z-index: 10;
                box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            }
        </style>
        <div id="approvals-table">
            @include('admin.nearby.partials.approvals-table', ['businesses' => $businesses])
        </div>
    </div>
    
    <div class="mt-5">
        {{ $businesses->appends(request()->query())->links() }}
    </div>
</div>
<!-- END: HTML Table Data -->

<!-- Bulk Approve Modal -->
<div id="bulk-approve-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="font-medium text-base mr-auto">Confirm Bulk Approval</h2>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to approve the selected businesses?</p>
                <p class="text-gray-600 mt-2 text-sm">This will approve <span id="selected-count">0</span> businesses at once.</p>
            </div>
            <div class="modal-footer">
                <button type="button" data-dismiss="modal" class="btn btn-outline-secondary w-20 mr-1">Cancel</button>
                <button type="button" class="btn btn-success w-20" id="confirm-bulk-approve">Approve</button>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Reject Modal -->
<div id="bulk-reject-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="font-medium text-base mr-auto">Confirm Bulk Rejection</h2>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to reject the selected businesses?</p>
                <p class="text-gray-600 mt-2 text-sm">This will reject <span id="reject-count">0</span> businesses at once.</p>
            </div>
            <div class="modal-footer">
                <button type="button" data-dismiss="modal" class="btn btn-outline-secondary w-20 mr-1">Cancel</button>
                <button type="button" class="btn btn-danger w-20" id="confirm-bulk-reject">Reject</button>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Delete Modal -->
<div id="bulk-delete-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="font-medium text-base mr-auto">Confirm Bulk Deletion</h2>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the selected businesses?</p>
                <p class="text-red-600 mt-2 text-sm font-medium">This action cannot be undone! This will permanently delete <span id="delete-count">0</span> businesses and all their associated data.</p>
            </div>
            <div class="modal-footer">
                <button type="button" data-dismiss="modal" class="btn btn-outline-secondary w-20 mr-1">Cancel</button>
                <button type="button" class="btn btn-danger w-20" id="confirm-bulk-delete">Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function($) {
        'use strict';
        
        $(document).ready(function() {
            // Check for success message from sessionStorage
            const successMsg = sessionStorage.getItem('bulkDeleteSuccess');
            if(successMsg) {
                // Create and display success notification
                showNotification(successMsg, 'success');
                // Clear the message
                sessionStorage.removeItem('bulkDeleteSuccess');
            }
            
            // Function to show notification
            function showNotification(message, type) {
                const bgColor = type === 'success' ? 'bg-green-600' : 'bg-red-600';
                const icon = type === 'success' ? '✅' : '❌';
                
                const notification = $(`
                    <div class="fixed top-5 right-5 z-50 ${bgColor} px-6 py-4 rounded-lg shadow-lg text-white transition-opacity duration-500" style="min-width: 300px;">
                        ${icon} ${message}
                    </div>
                `);
                
                $('body').append(notification);
                
                setTimeout(() => {
                    notification.css('opacity', '0');
                    setTimeout(() => notification.remove(), 500);
                }, 5000);
            }
            
            let selectedIds = [];
            
            // Select All functionality
            $('#select-all').on('change', function() {
                $('.business-checkbox').prop('checked', $(this).is(':checked'));
                updateSelectedIds();
            });
            
            $(document).on('change', '.business-checkbox', function() {
                if(!$(this).is(':checked')) {
                    $('#select-all').prop('checked', false);
                } else {
                    let allChecked = $('.business-checkbox:checked').length === $('.business-checkbox').length;
                    $('#select-all').prop('checked', allChecked);
                }
                updateSelectedIds();
            });
            
            function updateSelectedIds() {
                selectedIds = [];
                $('.business-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                });
                
                let count = selectedIds.length;
                $('#bulk-approve-btn, #bulk-reject-btn, #bulk-delete-btn').prop('disabled', count === 0);
                $('#selected-count, #reject-count, #delete-count').text(count);
            }
            
            // Bulk Approve
            $('#bulk-approve-btn').on('click', function() {
                if(selectedIds.length > 0) {
                    cash('#bulk-approve-modal').modal('show');
                }
            });
            
            $('#confirm-bulk-approve').on('click', function() {
                $.ajax({
                    url: '{{ route('nearby.approvals.bulk-approve') }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        business_ids: selectedIds
                    },
                    success: function(response) {
                        window.location.reload();
                    },
                    error: function(xhr) {
                        alert('Error processing bulk approval');
                    }
                });
            });
            
            // Bulk Reject
            $('#bulk-reject-btn').on('click', function() {
                if(selectedIds.length > 0) {
                    cash('#bulk-reject-modal').modal('show');
                }
            });
            
            $('#confirm-bulk-reject').on('click', function() {
                $.ajax({
                    url: '{{ route('nearby.approvals.bulk-reject') }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        business_ids: selectedIds
                    },
                    success: function(response) {
                        window.location.reload();
                    },
                    error: function(xhr) {
                        alert('Error processing bulk rejection');
                    }
                });
            });
            
            // Bulk Delete
            $('#bulk-delete-btn').on('click', function() {
                if(selectedIds.length > 0) {
                    cash('#bulk-delete-modal').modal('show');
                }
            });
            
            $('#confirm-bulk-delete').on('click', function() {
                $.ajax({
                    url: '{{ route('nearby.businesses.bulk-delete') }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        business_ids: selectedIds
                    },
                    success: function(response) {
                        if(response.success) {
                            // Store success message in sessionStorage
                            sessionStorage.setItem('bulkDeleteSuccess', response.message);
                            window.location.reload();
                        } else {
                            alert(response.message || 'Error processing bulk deletion');
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = 'Error processing bulk deletion';
                        if(xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        alert(errorMsg);
                    }
                });
            });
            
            // Auto-submit on filter change
            $('select[name="category_id"], select[name="neighborhood_id"]').on('change', function() {
                $('#filter-form').submit();
            });
            
            // City filter - show/hide neighborhoods based on selected city
            $('#city_filter').on('change', function() {
                const selectedCityId = $(this).val();
                const $neighborhoodFilter = $('#neighborhood_filter');
                
                if (selectedCityId) {
                    // Hide all neighborhoods
                    $neighborhoodFilter.find('option').each(function() {
                        const $option = $(this);
                        const cityId = $option.data('city-id');
                        
                        if ($option.val() === '') {
                            // Keep "All Neighborhoods" option visible
                            $option.show();
                        } else if (cityId == selectedCityId) {
                            $option.show();
                        } else {
                            $option.hide();
                        }
                    });
                    
                    // Reset neighborhood selection if current selection is not in the filtered city
                    const currentNeighborhood = $neighborhoodFilter.val();
                    if (currentNeighborhood) {
                        const currentCityId = $neighborhoodFilter.find('option:selected').data('city-id');
                        if (currentCityId != selectedCityId) {
                            $neighborhoodFilter.val('');
                        }
                    }
                } else {
                    // Show all neighborhoods
                    $neighborhoodFilter.find('option').show();
                }
                
                // Auto-submit when city changes
                $('#filter-form').submit();
            });
        });
    })(jQuery);
</script>
@endpush
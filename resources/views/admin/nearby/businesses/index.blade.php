@extends('admin.layout.app')

@section('content')
<div class="intro-y flex flex-col sm:flex-row items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">
        Nearby Businesses Management
    </h2>
    <div class="w-full sm:w-auto flex mt-4 sm:mt-0">
        <a href="{{ route('nearby.businesses.create') }}" class="btn btn-primary shadow-md mr-2 flex items-center justify-center">
            <i data-feather="plus-circle" class="w-4 h-4 mr-2"></i> Add New Business
        </a>
        <button class="btn btn-outline-secondary" id="export-excel" onclick="exportTableToExcel()">
            <i data-feather="download" class="w-4 h-4 mr-2"></i> Export
        </button>
    </div>
</div>

<!-- Stats Cards - Enhanced -->
<div class="grid grid-cols-12 gap-4 mt-5">
    <div class="col-span-12 sm:col-span-6 lg:col-span-3 xl:col-span-2 intro-y">
        <div class="report-box zoom-in">
            <div class="box p-3 sm:p-5">
                <div class="flex">
                    <i data-feather="briefcase" class="report-box__icon text-theme-10"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-medium leading-8 mt-4 sm:mt-6">{{ $stats['total'] ?? 0 }}</div>
                <div class="text-xs sm:text-base text-gray-600 mt-1 truncate">Total Businesses</div>
            </div>
        </div>
    </div>
    <div class="col-span-12 sm:col-span-6 lg:col-span-3 xl:col-span-2 intro-y">
        <div class="report-box zoom-in">
            <div class="box p-3 sm:p-5">
                <div class="flex">
                    <i data-feather="clock" class="report-box__icon text-theme-12"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-medium leading-8 mt-4 sm:mt-6">{{ $stats['pending'] ?? 0 }}</div>
                <div class="text-xs sm:text-base text-gray-600 mt-1 truncate">Pending Approval</div>
            </div>
        </div>
    </div>
    <div class="col-span-12 sm:col-span-6 lg:col-span-3 xl:col-span-2 intro-y">
        <div class="report-box zoom-in">
            <div class="box p-3 sm:p-5">
                <div class="flex">
                    <i data-feather="check-circle" class="report-box__icon text-theme-9"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-medium leading-8 mt-4 sm:mt-6">{{ $stats['approved'] ?? 0 }}</div>
                <div class="text-xs sm:text-base text-gray-600 mt-1 truncate">Approved</div>
            </div>
        </div>
    </div>
    <div class="col-span-12 sm:col-span-6 lg:col-span-3 xl:col-span-2 intro-y">
        <div class="report-box zoom-in">
            <div class="box p-3 sm:p-5">
                <div class="flex">
                    <i data-feather="x-circle" class="report-box__icon text-theme-6"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-medium leading-8 mt-4 sm:mt-6">{{ $stats['rejected'] ?? 0 }}</div>
                <div class="text-xs sm:text-base text-gray-600 mt-1 truncate">Rejected</div>
            </div>
        </div>
    </div>
    <div class="col-span-12 sm:col-span-6 lg:col-span-3 xl:col-span-2 intro-y">
        <div class="report-box zoom-in">
            <div class="box p-3 sm:p-5">
                <div class="flex">
                    <i data-feather="power" class="report-box__icon text-theme-11"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-medium leading-8 mt-4 sm:mt-6">{{ $stats['open_now'] ?? 0 }}</div>
                <div class="text-xs sm:text-base text-gray-600 mt-1 truncate">Open Now</div>
            </div>
        </div>
    </div>
    <div class="col-span-12 sm:col-span-6 lg:col-span-3 xl:col-span-2 intro-y">
        <div class="report-box zoom-in">
            <div class="box p-3 sm:p-5">
                <div class="flex">
                    <i data-feather="file-text" class="report-box__icon text-theme-14"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-medium leading-8 mt-4 sm:mt-6">{{ $stats['documents_complete'] ?? 0 }}</div>
                <div class="text-xs sm:text-base text-gray-600 mt-1 truncate">Docs Complete</div>
            </div>
        </div>
    </div>
</div>

<!-- BEGIN: HTML Table Data -->
<div class="intro-y box p-5 mt-5">
    <!-- Filter Form - Enhanced with new filters -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <form id="filter-form" class="flex-1" action="{{ route('nearby.businesses.index') }}" method="GET">
            <div class="flex flex-wrap items-center gap-3">
                <!-- Status Filter -->
                <div class="flex items-center">
                    <label class="text-sm font-medium whitespace-nowrap mr-2">Status:</label>
                    <select name="status" class="form-select text-sm w-[110px]">
                        <option value="">All</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                
                <!-- Category Filter -->
                <div class="flex items-center">
                    <label class="text-sm font-medium whitespace-nowrap mr-2">Category:</label>
                    <select name="category_id" class="form-select text-sm w-[130px]">
                        <option value="">All</option>
                        @foreach($categories ?? [] as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <!-- Neighborhood Filter -->
                <div class="flex items-center">
                    <label class="text-sm font-medium whitespace-nowrap mr-2">Neighborhood:</label>
                    <select name="neighborhood_id" class="form-select text-sm w-[130px]">
                        <option value="">All</option>
                        @foreach($neighborhoods ?? [] as $neigh)
                            <option value="{{ $neigh->id }}" {{ request('neighborhood_id') == $neigh->id ? 'selected' : '' }}>
                                {{ $neigh->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <!-- Creator Filter -->
                <div class="flex items-center">
                    <label class="text-sm font-medium whitespace-nowrap mr-2">Creator:</label>
                    <select name="created_by_type" class="form-select text-sm w-[100px]">
                        <option value="">All</option>
                        <option value="admin" {{ request('created_by_type') == 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="user" {{ request('created_by_type') == 'user' ? 'selected' : '' }}>User</option>
                    </select>
                </div>
                
                <!-- Search Input -->
                <div class="flex items-center flex-1 min-w-[200px]">
                    <label class="text-sm font-medium whitespace-nowrap mr-2">Search:</label>
                    <input type="text" name="search" class="form-control text-sm w-full" 
                           placeholder="Name, email, phone..." value="{{ request('search') }}">
                </div>
                
                <!-- Filter Buttons -->
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('nearby.businesses.index') }}" class="btn btn-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Table -->
    <div class="overflow-x-auto mt-5">
        <div id="businesses-table" class="overflow-x-auto">
            @include('admin.nearby.partials.businesses-table', ['businesses' => $businesses])
        </div>
    </div>
    
    <!-- Pagination -->
    <div class="mt-5">
        {{ $businesses->appends(request()->query())->links() }}
    </div>
</div>
<!-- END: HTML Table Data -->

<!-- Delete Confirmation Modal -->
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
            <div class="modal-footer flex flex-col sm:flex-row gap-2">
                <button type="button" data-dismiss="modal" class="btn btn-outline-secondary w-full sm:w-20">Cancel</button>
                <form method="POST" action="" id="delete-form" class="w-full sm:w-auto">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger w-full sm:w-20">Delete</button>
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
            <div class="modal-footer flex flex-col sm:flex-row gap-2">
                <button type="button" data-dismiss="modal" class="btn btn-outline-secondary w-full sm:w-20">Cancel</button>
                <form method="POST" action="" id="toggle-form" class="w-full sm:w-auto">
                    @csrf
                    <button type="submit" class="btn btn-warning w-full sm:w-20" id="toggle-modal-btn">Confirm</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Auto-submit on filter change
        $('select[name="status"], select[name="category_id"], select[name="neighborhood_id"], select[name="created_by_type"]').on('change', function() {
            $('#filter-form').submit();
        });
        
        // Delete business
        $(document).on('click', '.delete-business', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            let name = $(this).data('name');
            
            $('#delete-business-name').text(name);
            $('#delete-form').attr('action', '{{ url("admin/nearby/businesses") }}/' + id);
            
            // Use cash or bootstrap modal based on your setup
            if (typeof cash !== 'undefined') {
                cash('#delete-modal').modal('show');
            } else {
                $('#delete-modal').modal('show');
            }
        });
        
        // Toggle active status
        $(document).on('click', '.toggle-active', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            let name = $(this).data('name');
            let currentStatus = $(this).data('current');
            let newStatus = currentStatus == 1 ? 'deactivate' : 'activate';
            
            $('#toggle-modal-title').text(newStatus === 'activate' ? 'Activate Business' : 'Deactivate Business');
            $('#toggle-modal-message').text('Are you sure you want to ' + newStatus + ' ' + name + '?');
            $('#toggle-modal-btn').text(newStatus === 'activate' ? 'Activate' : 'Deactivate');
            $('#toggle-form').attr('action', '{{ url("admin/nearby/businesses") }}/' + id + '/toggle-active');
            
            if (typeof cash !== 'undefined') {
                cash('#toggle-modal').modal('show');
            } else {
                $('#toggle-modal').modal('show');
            }
        });
        
        // View business
        $(document).on('click', '.view-business', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            window.location.href = '{{ url("admin/nearby/businesses") }}/' + id;
        });
        
        // Quick edit
        $(document).on('click', '.quick-edit', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            window.location.href = '{{ url("admin/nearby/businesses") }}/' + id + '/edit';
        });
    });
    
    // Export function
    function exportTableToExcel() {
        // Simple export - you can enhance this
        let params = $('#filter-form').serialize();
        window.location.href = '{{ route("nearby.businesses.index") }}?export=1&' + params;
    }
</script>
@endpush
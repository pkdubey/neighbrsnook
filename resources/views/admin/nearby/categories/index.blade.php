@extends('admin.layout.app')

@section('content')
<div class="intro-y flex flex-col sm:flex-row items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">
        Nearby Business Categories
    </h2>
    <div class="w-full sm:w-auto flex mt-4 sm:mt-0">
        <a href="{{ route('nearby.categories.create') }}" class="btn btn-primary shadow-md mr-2">
            <i data-feather="plus-circle" class="w-4 h-4 mr-2"></i> Add New Category
        </a>
    </div>
</div>

<!-- BEGIN: HTML Table Data -->
<div class="intro-y box p-5 mt-5">
    <div class="flex flex-col sm:flex-row sm:items-end xl:items-start">
        <form id="filter-form" class="xl:flex sm:mr-auto" action="{{ route('nearby.categories.index') }}" method="GET">
            <div class="sm:flex items-center sm:mr-4">
                <label class="w-12 flex-none xl:w-auto xl:flex-initial mr-2">Search</label>
                <input type="text" name="search" class="form-control sm:w-40 2xl:w-full mt-2 sm:mt-0" 
                       placeholder="Search by name..." value="{{ request('search') }}">
            </div>
            <div class="sm:flex items-center sm:mr-4 mt-2 xl:mt-0">
                <label class="w-12 flex-none xl:w-auto xl:flex-initial mr-2">Status</label>
                <select name="status" class="form-select w-full mt-2 sm:mt-0 sm:w-32 2xl:w-full">
                    <option value="">All</option>
                    <option value="1" {{ request('status') == '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ request('status') == '0' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="mt-2 xl:mt-0">
                <button type="submit" class="btn btn-primary w-full sm:w-16">Filter</button>
                <a href="{{ route('nearby.categories.index') }}" class="btn btn-secondary w-full sm:w-16 mt-2 sm:mt-0 sm:ml-2">Reset</a>
            </div>
        </form>
        <div class="flex mt-5 sm:mt-0">
            <button class="btn btn-outline-secondary w-1/2 sm:w-auto mr-2">
                <i data-feather="file-text" class="w-4 h-4 mr-2"></i> Export Excel
            </button>
            <button class="btn btn-outline-secondary w-1/2 sm:w-auto">
                <i data-feather="file-text" class="w-4 h-4 mr-2"></i> Export PDF
            </button>
        </div>
    </div>
    
    <div class="overflow-x-auto scrollbar-hidden">
        <div id="categories-table" class="mt-5 table-report">
            @include('admin.nearby.partials.categories-table', ['categories' => $categories])
        </div>
    </div>
    
    <div class="mt-5">
        {{ $categories->appends(request()->query())->links() }}
    </div>
</div>
<!-- END: HTML Table Data -->
@endsection

@push('scripts')
<script>
    $(document).on('click', '.toggle-status', function(e) {
        e.preventDefault();
        let url = $(this).attr('href');
        let row = $(this).closest('tr');
        
        $.ajax({
            url: url,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if(response.success) {
                    // Update status badge without reload
                    let statusBadge = row.find('.status-badge');
                    let currentStatus = statusBadge.text().trim();
                    
                    if(currentStatus == 'Active') {
                        statusBadge.removeClass('text-theme-9').addClass('text-theme-6').text('Inactive');
                        row.find('.toggle-status i').attr('data-feather', 'power');
                        feather.replace();
                    } else {
                        statusBadge.removeClass('text-theme-6').addClass('text-theme-9').text('Active');
                    }
                }
            },
            error: function(xhr) {
                console.log(xhr.responseText);
            }
        });
    });
    
    $(document).on('click', '.delete-category', function(e) {
        e.preventDefault();
        let url = $(this).attr('href');
        let row = $(this).closest('tr');
        
        if(confirm('Are you sure you want to delete this category? This action cannot be undone.')) {
            $.ajax({
                url: url,
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if(response.success) {
                        row.fadeOut(300, function() {
                            $(this).remove();
                        });
                        
                        // Show success message
                        let alertHtml = '<div class="alert alert-success alert-dismissible show flex items-center mb-2" role="alert">' +
                            '<i data-feather="check-circle" class="w-6 h-6 mr-2"></i>' +
                            response.message +
                            '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">' +
                            '<i data-feather="x" class="w-4 h-4"></i>' +
                            '</button>' +
                            '</div>';
                        $('.intro-y.box').before(alertHtml);
                        feather.replace();
                        
                        // Auto dismiss after 3 seconds
                        setTimeout(function() {
                            $('.alert-success').fadeOut();
                        }, 3000);
                    } else {
                        alert(response.message || 'Error deleting category.');
                    }
                },
                error: function(xhr) {
                    let message = 'Error deleting category. Please try again.';
                    if(xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    alert(message);
                }
            });
        }
    });
</script>
@endpush
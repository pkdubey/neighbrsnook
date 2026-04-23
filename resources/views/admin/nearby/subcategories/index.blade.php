@extends('admin.layout.app')

@section('content')
<div class="intro-y flex flex-col sm:flex-row items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">
        Nearby Business Subcategories
    </h2>
    <div class="w-full sm:w-auto flex mt-4 sm:mt-0">
        <a href="{{ route('nearby.subcategories.create') }}" class="btn btn-primary shadow-md mr-2">
            <i data-feather="plus-circle" class="w-4 h-4 mr-2"></i> Add New Subcategory
        </a>
    </div>
</div>

<!-- BEGIN: HTML Table Data -->
<div class="intro-y box p-5 mt-5">
    <div class="flex flex-col sm:flex-row sm:items-end xl:items-start">
        <form id="filter-form" class="xl:flex sm:mr-auto" action="{{ route('nearby.subcategories.index') }}" method="GET">
            <div class="sm:flex items-center sm:mr-4">
                <label class="w-12 flex-none xl:w-auto xl:flex-initial mr-2">Category</label>
                <select name="category_id" class="form-select w-full mt-2 sm:mt-0 sm:w-40">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:flex items-center sm:mr-4 mt-2 xl:mt-0">
                <label class="w-12 flex-none xl:w-auto xl:flex-initial mr-2">Search</label>
                <input type="text" name="search" class="form-control sm:w-40 2xl:w-full mt-2 sm:mt-0" 
                       placeholder="Search by name..." value="{{ request('search') }}">
            </div>
            <div class="mt-2 xl:mt-0">
                <button type="submit" class="btn btn-primary w-full sm:w-16">Filter</button>
                <a href="{{ route('nearby.subcategories.index') }}" class="btn btn-secondary w-full sm:w-16 mt-2 sm:mt-0 sm:ml-2">Reset</a>
            </div>
        </form>
    </div>
    
    <div class="overflow-x-auto scrollbar-hidden">
        <div id="subcategories-table" class="mt-5 table-report">
            @include('admin.nearby.partials.subcategories-table', ['subcategories' => $subcategories])
        </div>
    </div>
    
    <div class="mt-5">
        {{ $subcategories->appends(request()->query())->links() }}
    </div>
</div>
<!-- END: HTML Table Data -->
@endsection

@push('scripts')
<script>
    $(document).on('click', '.toggle-status', function(e) {
        e.preventDefault();
        let url = $(this).attr('href');
        
        $.ajax({
            url: url,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                window.location.reload();
            },
            error: function(xhr) {
                console.log(xhr.responseText);
            }
        });
    });
    
    $(document).on('click', '.delete-subcategory', function(e) {
        e.preventDefault();
        let url = $(this).attr('href');
        
        if(confirm('Are you sure you want to delete this subcategory? This action cannot be undone.')) {
            $.ajax({
                url: url,
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    window.location.reload();
                },
                error: function(xhr) {
                    alert('Error deleting subcategory. Please try again.');
                }
            });
        }
    });
    
    // Auto-submit on category change
    $('select[name="category_id"]').on('change', function() {
        $('#filter-form').submit();
    });
</script>
@endpush
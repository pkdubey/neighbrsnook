@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Verified Members List</h2>
        <div class="flex items-center sm:ml-auto mt-3 sm:mt-0">
			<a href="{{ route('admin.export_members_pdf') }}" 
				class="ml-3 btn box flex items-center text-gray-700 dark:text-gray-300">
				<img src="https://upload.wikimedia.org/wikipedia/commons/8/87/PDF_file_icon.svg" alt="PDF Icon"
				class="w-4 h-4 mr-2">PDF
			</a>
			<a href="{{ route('admin.export_members', ['page' => $users->currentPage()]) }}" 
			   class="ml-3 btn box flex items-center text-gray-700 dark:text-gray-300">
				<img src="https://upload.wikimedia.org/wikipedia/commons/archive/7/73/20221202081051%21Microsoft_Excel_2013-2019_logo.svg"
				alt="Excel Icon" class="w-4 h-4 mr-2">Excel
			</a> 
            <div class="ml-3 w-56 relative text-gray-700 dark:text-gray-300">
                <input id="searchInput" type="text" class="form-control w-56 box pr-10 placeholder-theme-13" placeholder="Search...">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                    class="feather feather-search w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </div>
        </div>
    </div>

    <div class="p-5 border-b border-gray-200 bg-white overflow-x-auto">
        <form id="filter-form" action="{{ route('admin.members') }}" method="GET">
            <div class="flex flex-nowrap gap-3 items-center min-w-max">
                <div class="flex items-center gap-2 whitespace-nowrap">
                    <label class="text-sm font-medium">City:</label>
                    <select name="city" id="cityFilter" class="form-control w-40">
                        <option value="">All Cities</option>
                        @php
                            $cities = \App\Models\City::where('status', 1)
                                ->whereHas('state', function($q) {
                                    $q->where('country_id', 100);
                                })
                                ->orderBy('name', 'asc')
                                ->get(['id', 'name']);
                        @endphp
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" {{ request('city') == $city->id ? 'selected' : '' }}>
                                {{ $city->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 whitespace-nowrap">
                    <label class="text-sm font-medium">Neighborhood:</label>
                    <select name="neighborhood" id="neighborhoodFilter" class="form-control w-44">
                        <option value="">All Neighborhoods</option>
                        @php
                            $neighborhoods = \App\Models\Neighborhood::where('status', 1)
                                ->where('country_id', 100)
                                ->orderBy('name', 'asc')
                                ->get(['id', 'name', 'city_id']);
                        @endphp
                        @foreach($neighborhoods as $neigh)
                            <option value="{{ $neigh->id }}" 
                                    data-city-id="{{ $neigh->city_id }}"
                                    {{ request('neighborhood') == $neigh->id ? 'selected' : '' }}
                                    style="{{ request('city') && $neigh->city_id != request('city') ? 'display:none;' : '' }}">
                                {{ $neigh->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 whitespace-nowrap">
                    <label class="text-sm font-medium">From:</label>
                    <input type="date" name="date_from" id="dateFrom" class="form-control w-40" value="{{ request('date_from') }}">
                </div>
                <div class="flex items-center gap-2 whitespace-nowrap">
                    <label class="text-sm font-medium">To:</label>
                    <input type="date" name="date_to" id="dateTo" class="form-control w-40" value="{{ request('date_to') }}">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn btn-primary whitespace-nowrap px-4">Apply</button>
                    <a href="{{ route('admin.members') }}" class="btn btn-secondary whitespace-nowrap px-4">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <div class="p-2" id="responsive-table">
        <div class="preview">
            <div class="overflow-x-auto">
                @include('admin.partials.members-list-table', ['users' => $users])
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const responsiveTable = document.getElementById('responsive-table');
        const cityFilter = document.getElementById('cityFilter');
        const neighborhoodFilter = document.getElementById('neighborhoodFilter');
        const filterForm = document.getElementById('filter-form');
        
        // Get initial search value from URL
        const urlParams = new URLSearchParams(window.location.search);
        const initialSearch = urlParams.get('search') || '';
        
        // Set search input value if it exists in URL
        if (searchInput && initialSearch) {
            searchInput.value = initialSearch;
        }
        
        // City filter - show/hide neighborhoods based on selected city
        if (cityFilter) {
            cityFilter.addEventListener('change', function() {
                const selectedCityId = this.value;
                
                if (selectedCityId) {
                    // Hide all neighborhoods except those in selected city
                    Array.from(neighborhoodFilter.options).forEach(function(option) {
                        const cityId = option.getAttribute('data-city-id');
                        
                        if (option.value === '') {
                            option.style.display = '';
                        } else if (cityId == selectedCityId) {
                            option.style.display = '';
                        } else {
                            option.style.display = 'none';
                        }
                    });
                    
                    // Reset neighborhood if not in selected city
                    const currentNeighborhood = neighborhoodFilter.value;
                    if (currentNeighborhood) {
                        const selectedOption = neighborhoodFilter.options[neighborhoodFilter.selectedIndex];
                        const currentCityId = selectedOption.getAttribute('data-city-id');
                        if (currentCityId != selectedCityId) {
                            neighborhoodFilter.value = '';
                        }
                    }
                } else {
                    // Show all neighborhoods
                    Array.from(neighborhoodFilter.options).forEach(function(option) {
                        option.style.display = '';
                    });
                }
            });
        }
        
        // AJAX search functionality
        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                let searchQuery = e.target.value.trim();
                let url = new URL('{{ route("admin.members") }}', window.location.origin);
                
                if (searchQuery) {
                    url.searchParams.set('search', searchQuery);
                }
                
                // Preserve filter parameters
                const currentParams = new URLSearchParams(window.location.search);
                ['city', 'neighborhood', 'date_from', 'date_to', 'status'].forEach(param => {
                    const value = currentParams.get(param);
                    if (value) {
                        url.searchParams.set(param, value);
                    }
                });
                
                responsiveTable.innerHTML = '<div class="text-center p-4">Loading...</div>';
                
                fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.text())
                .then(data => {
                    responsiveTable.innerHTML = data;
                    history.pushState(null, '', url);
                })
                .catch(error => {
                    console.error('Error:', error);
                    responsiveTable.innerHTML = '<div class="text-center text-red-500 p-4">Error loading data.</div>';
                });
            });
        }
        
        // Handle filter form submission with AJAX
        if (filterForm) {
            filterForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                let url = new URL('{{ route("admin.members") }}', window.location.origin);
                const formData = new FormData(filterForm);
                
                // Add form data to URL
                formData.forEach((value, key) => {
                    if (value) {
                        url.searchParams.set(key, value);
                    }
                });
                
                // Preserve search parameter
                const currentSearch = searchInput.value.trim();
                if (currentSearch) {
                    url.searchParams.set('search', currentSearch);
                }
                
                responsiveTable.innerHTML = '<div class="text-center p-4">Loading...</div>';
                
                fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.text())
                .then(data => {
                    responsiveTable.innerHTML = data;
                    history.pushState(null, '', url);
                })
                .catch(error => {
                    console.error('Error:', error);
                    responsiveTable.innerHTML = '<div class="text-center text-red-500 p-4">Error loading data.</div>';
                });
            });
        }
        
        // Handle pagination clicks
        document.addEventListener('click', function(e) {
            const paginationLink = e.target.closest('.pagination a');
            if (paginationLink) {
                e.preventDefault();
                
                let url = new URL(paginationLink.getAttribute('href'), window.location.origin);
                
                // Preserve all current parameters
                const currentParams = new URLSearchParams(window.location.search);
                currentParams.forEach((value, key) => {
                    if (key !== 'page') {
                        url.searchParams.set(key, value);
                    }
                });
                
                responsiveTable.innerHTML = '<div class="text-center p-4">Loading...</div>';
                
                fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.text())
                .then(data => {
                    responsiveTable.innerHTML = data;
                    history.pushState(null, '', url);
                })
                .catch(error => {
                    console.error('Error:', error);
                    responsiveTable.innerHTML = '<div class="text-center text-red-500 p-4">Error loading data.</div>';
                });
            }
        });
    });
</script>
@endsection
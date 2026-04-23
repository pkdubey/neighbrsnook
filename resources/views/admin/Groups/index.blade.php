@extends('admin.layout.app')
@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Group List</h2>
        <div class="flex items-center sm:ml-auto mt-3 sm:mt-0 gap-2">
			<a href="{{ route('groups.export.excel') }}" class="ml-3 btn box flex items-center text-gray-700 dark:text-gray-300">
                <img src="https://upload.wikimedia.org/wikipedia/commons/archive/7/73/20221202081051%21Microsoft_Excel_2013-2019_logo.svg"
                alt="Excel Icon" class="w-4 h-4 mr-2">
                Excel
            </a>
            <a href="{{ route('groups.export.pdf') }}" class="ml-3 btn box flex items-center text-gray-700 dark:text-gray-300">
                <img src="https://upload.wikimedia.org/wikipedia/commons/8/87/PDF_file_icon.svg" alt="PDF Icon" class="w-4 h-4 mr-2">
                PDF
            </a>
            <!-- 🔎 Search Input -->
            <div class="ml-3 w-56 relative text-gray-700 dark:text-gray-300">
                <input id="searchInput" type="text"
                    class="form-control w-56 box pr-10 placeholder-theme-13"
                    placeholder="Search...">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                    class="feather feather-search w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </div>
        </div>
    </div>

    <div class="p-2" id="responsive-table">
        <div class="preview">
            <div class="overflow-x-auto">
                @include('admin.partials.group-list-table', ['groups' => $groups])
            </div>
        </div>
        
    <div class="mt-4">{{ $groups->links() }}</div>
    </div>
</div>



<script>
    // 🔎 Search live
    document.getElementById('searchInput').addEventListener('input', function(e) {
        let searchQuery = e.target.value.trim();
        let url = `{{ route('Index.groups') }}?query=${encodeURIComponent(searchQuery)}`;

        document.getElementById('responsive-table').innerHTML = '<div class="text-center p-5">Loading...</div>';

        fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(data => {
                document.getElementById('responsive-table').innerHTML = data;
                history.pushState(null, '', url);
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('responsive-table').innerHTML = '<div class="text-center text-danger p-5">Error loading data.</div>';
            });
    });

    // 🔄 Handle pagination with search
    document.addEventListener('click', function(e) {
        const paginationLink = e.target.closest('.pagination a');
        if (paginationLink) {
            e.preventDefault();
            let url = new URL(paginationLink.getAttribute('href'), window.location.origin);

            let searchQuery = document.getElementById('searchInput').value.trim();
            if (searchQuery) {
                url.searchParams.set('query', searchQuery);
            }

            document.getElementById('responsive-table').innerHTML = '<div class="text-center p-5">Loading...</div>';

            fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.text())
                .then(data => {
                    document.getElementById('responsive-table').innerHTML = data;
                    history.pushState(null, '', url);
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('responsive-table').innerHTML = '<div class="text-center text-red-500 p-5">Error loading data.</div>';
                });
        }
    });
</script>



<script>
    function openModal(id) {
        document.getElementById('modal-' + id).classList.remove('hidden');
        document.getElementById('modal-' + id).classList.add('flex');
    }

    function closeModal(id) {
        document.getElementById('modal-' + id).classList.remove('flex');
        document.getElementById('modal-' + id).classList.add('hidden');
    }
</script>
@endsection

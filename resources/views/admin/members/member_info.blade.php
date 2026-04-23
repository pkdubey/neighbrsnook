@extends('admin.layout.app')


@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Members Info</h2>


        <div class="flex items-center sm:ml-auto mt-3 sm:mt-0">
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




</div>
<div id="user_info">
    @include('admin.partials.members-info', ['users' => $users])
</div>



<script>
    document.getElementById('searchInput').addEventListener('input', function(e) {
        let searchQuery = e.target.value.trim();
        let url = `{{ route('members.info.index') }}?query=${encodeURIComponent(searchQuery)}`;

        document.getElementById('user_info').innerHTML = '<div class="text-center">Loading...</div>';

        fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(data => {
                document.getElementById('user_info').innerHTML = data;
                history.pushState(null, '', url);
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('user_info').innerHTML = '<div class="text-center text-danger">Error loading data.</div>';
            });
    });


    document.addEventListener('click', function(e) {
        const paginationLink = e.target.closest('.pagination a');
        if (paginationLink) {
            e.preventDefault();

            let url = new URL(paginationLink.getAttribute('href'), window.location.origin);

            let searchQuery = document.getElementById('searchInput').value.trim();
            if (searchQuery) {
                url.searchParams.set('query', searchQuery);
            }

            document.getElementById('user_info').innerHTML =
                '<div class="text-center">Loading...</div>';

            fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.text())
                .then(data => {
                    document.getElementById('user_info').innerHTML = data;
                    history.pushState(null, '', url);
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('user_info').innerHTML =
                        '<div class="text-center text-red-500">Error loading data.</div>';
                });
        }
    });
</script>
@endsection
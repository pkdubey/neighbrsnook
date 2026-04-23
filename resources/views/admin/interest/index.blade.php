@extends('admin.layout.app')

@section('content')


<script>
    // 🔎 Search live
    document.getElementById('searchInput').addEventListener('input', function(e) {
        let searchQuery = e.target.value.trim();
        let url = `{{ route('admin.events.index') }}?query=${encodeURIComponent(searchQuery)}`;

        document.getElementById('responsive-table').innerHTML = '<div class="text-center p-5">Loading...</div>';

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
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

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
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
@endsection

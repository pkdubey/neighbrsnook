@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">🗑️ User Deletion Requests</h2>
        <div class="ml-4 flex items-center sm:ml-auto mt-3 sm:mt-0">
            <div class="ml-3 w-56 relative text-gray-700 dark:text-gray-300">
                <input id="searchInput" type="text" class="form-control w-56 box pr-10 placeholder-theme-13"
                    placeholder="Search..." value="{{ request('search') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                    class="feather feather-search w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </div>
        </div>
    </div>

    <div class="border-b border-gray-200">
            <nav class="flex space-x-4 p-3" aria-label="Tabs">
     
                <button class="tab-button text-gray-700 font-medium px-3 py-2 rounded hover:bg-gray-100 active bg-gray-200" data-tab="delete"><a href="{{ route('admin.user_deletions') }}"> Delete Account</a></button>
                <button class="tab-button text-gray-700 font-medium px-3 py-2 rounded hover:bg-gray-100" data-tab="deactivate"><a href="{{ route('admin.user_deactivations') }}">Deactivate Account</a></button>
            </nav>
        </div>

    <div id="responsive-table" class="p-2">
        @include('admin.partials.user-deletions-list-table', ['users' => $users])
    </div>
</div>

<script>
document.getElementById('searchInput').addEventListener('input', function(e) {
    let searchQuery = e.target.value.trim();
    let url = `{{ route('admin.user_deletions') }}?search=${encodeURIComponent(searchQuery)}`;
    document.getElementById('responsive-table').innerHTML = '<div class="text-center">Loading...</div>';
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.text()).then(html => {
            document.getElementById('responsive-table').innerHTML = html;
            history.pushState(null, '', url);
        });
});

document.addEventListener('click', function(e) {
    const link = e.target.closest('.pagination a');
    if (link) {
        e.preventDefault();
        fetch(link.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.text()).then(html => {
                document.getElementById('responsive-table').innerHTML = html;
                history.pushState(null, '', link.href);
            });
    }
});
</script>
@endsection

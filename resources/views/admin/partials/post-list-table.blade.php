<style>
    /* Sticky table container */
    .table-container {
        max-height: 90vh;
        /* Adjust height as needed */
        overflow: auto;
        position: relative;
    }

    /* Sticky header */
    .sticky-header th {
        position: sticky;
        top: 0;
        background-color: #e5e7eb;
        /* Gray-200 equivalent */
        z-index: 10;
        box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.4);
    }

    /* Dark mode header */
    .dark .sticky-header th {
        background-color: #374151;
        /* Dark gray equivalent */
    }

    /* Sticky first column */
    .sticky-column {
        position: sticky;
        left: 0;
        background-color: white;
        z-index: 5;
        box-shadow: 2px 0 2px -1px rgba(0, 0, 0, 0.4);
    }

    /* Dark mode first column */
    .dark .sticky-column {
        background-color: #1f2937;
        /* Dark mode background */
    }

    /* Sticky first column header (intersection of sticky header and column) */
    .sticky-header .sticky-column {
        z-index: 15;
        background-color: #e5e7eb;
    }

    .dark .sticky-header .sticky-column {
        background-color: #374151;
    }

    /* Table styling */
    .table {
        border-collapse: separate;
        border-spacing: 0;
    }
</style>
<div class="preview">
    <div class="table-container overflow-x-auto">
        <table id="postTable" class="table w-full">
            <thead class="sticky-header">
                <tr class="bg-gray-200">
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">#</th>
                    <th class="border p-2 dark:border-dark-5 whitespace-nowrap sticky-column">Username</th>
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Created On</th>
                    <th class="border p-2 dark:border-dark-5 whitespace-nowrap">Message</th>
                    <th class="border p-2 dark:border-dark-5 whitespace-nowrap">Neighborhood</th>
                    <th class="border p-2 dark:border-dark-5 whitespace-nowrap">Images</th>
                    <th class="border p-2 dark:border-dark-5 whitespace-nowrap">Videos</th>
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Likes</th>
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Comments</th>
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Details</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($posts as $index => $post)
                <tr class="bg-white border">
                    <td class="border border-gray-300 px-4 py-2 text-center">{{ $posts->firstItem() + $index }}</td>
                    <td class="border p-2 sticky-column whitespace-nowrap">
                        {{ $post->user->name ?? 'Unknown' }}
                    </td>
                    <td class="border p-2 text-center whitespace-nowrap">
                        {{ $post->created_at->format('d-m-Y H:i:s') }}
                    </td>
                    <td class="border p-2 whitespace-nowrap">
                        {{ Str::limit($post->message, 100) }}
                    </td>
                    <td class="border p-2 whitespace-nowrap">
                        {{ $post->user->Neighborhood->name ?? 'Not Found' }}
                    </td>
                    <td class="border p-2 whitespace-nowrap">
                        @php
                        $imageCount = $post->images->count();
                        $totalSizeBytes = $post->images->sum('image_size');
                        $totalSizeMB = $totalSizeBytes > 0 ? round($totalSizeBytes / (1024 * 1024), 2) : 0;
                        @endphp

                        <strong>Images:</strong> {{ $imageCount }} <br>
                        <strong>Size:</strong>
                        {{ $totalSizeMB > 0 ? $totalSizeMB . ' MB' : 'N/A' }}
                    </td>

                    <td class="border p-2 whitespace-nowrap">
                        @php
                        $videoCount = $post->videos->count();
                        $totalSizeBytes = $post->videos->sum('video_size');
                        $totalSizeMB = $totalSizeBytes > 0 ? round($totalSizeBytes / (1024 * 1024), 2) : 0;
                        @endphp

                        <strong>Videos:</strong> {{ $videoCount }} <br>
                        <strong>Size:</strong>
                        {{ $totalSizeMB > 0 ? $totalSizeMB . ' MB' : 'N/A' }}
                    </td>

                    <td class="border p-2 text-center whitespace-nowrap">
                        {{ $post->interactions->where('like_status', 1)->count() }}
                    </td>
                    <td class="border p-2 text-center whitespace-nowrap">
                        {{ $post->comments->count() }}
                    </td>
                    <td class="border p-2 text-center whitespace-nowrap">
                        <a class="flex items-center text-theme-1" href="{{ route('getpostsDetails', ['id' => $post->id]) }}">
                            <i data-feather="eye" class="w-4 h-4 mr-1"></i> Details
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<div class="mt-4">
    {{ $posts->links() }}
</div>
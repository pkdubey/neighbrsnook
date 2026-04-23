<style>
/* Sticky table container */
.table-container {
    max-height: 90vh; /* Adjust height as needed */
    overflow: auto;
    position: relative;
}

/* Sticky header */
.sticky-header th {
    position: sticky;
    top: 0;
    background-color: #e5e7eb; /* Gray-200 equivalent */
    z-index: 10;
    box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.4);
}

/* Dark mode header */
.dark .sticky-header th {
    background-color: #374151; /* Dark gray equivalent */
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
    background-color: #1f2937; /* Dark mode background */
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
        <table id="postTable" class="table">
            <thead class="sticky-header">
				<tr class="bg-gray-200">
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">#ID</th>
                    <th class="border p-2 dark:border-dark-5 whitespace-nowrap sticky-header sticky-column">Title</th>
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Event ID</th>
                    <th class="border p-2 dark:border-dark-5 whitespace-nowrap sticky-header">Neighborhood</th>
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Created By</th>
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Event Start</th>
					<th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Event End</th>
					<th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Images</th>
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Status</th>
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Created At</th>
                    <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Actions</th>
                </tr>
            </thead>
            <tbody>
               @forelse($data as $index =>$event)
                <tr>
                    <td class="border p-2">{{ $index + 1 }}</td>
                    <td class="border p-2 whitespace-nowrap sticky-column">{{ $event->title }}</td>
                    <td class="border p-2">{{ $event->id }}</td>

                    <td class="border p-2 whitespace-nowrap">{{ $event->neighborhood->name ?? '-' }}</td>
                    <td class="border p-2 text-center whitespace-nowrap">{{ $event->user->first_name ?? 'N/A' }} {{ $event->user->last_name ?? '' }}</td>
                    <td class="border p-2 text-center whitespace-nowrap">{{ \Carbon\Carbon::parse($event->event_date)->format('d M Y') }}</td>
					<td class="border p-2 text-center whitespace-nowrap">{{ \Carbon\Carbon::parse($event->event_end_date)->format('d M Y') }}</td>
					<td class="border p-2 whitespace-nowrap">
						<strong>Images:</strong> {{ $event->images_count ?? 0 }} <br>
						<strong>Size:</strong> {{ $event->formatted_total_images_size }}
					</td>
                    <td class="border p-2 text-center whitespace-nowrap">
                        @if($event->status)
                        <span class="badge bg-success">Active</span>
                        @else
                        <span class="badge bg-danger">Inactive</span>
                        @endif
                    </td>
                    <td class="border p-2 text-center whitespace-nowrap">{{ $event->created_at->format('d M Y h:i A') }}</td>
                    <td class="border p-2 text-center whitespace-nowrap">
                        <a href="{{ route('admin.events.show', $event->id) }}" class="btn btn-sm btn-primary">View</a>
                        <form action="{{ route('admin.events.destroy', $event->id) }}" method="POST" class="inline-block ml-1" onsubmit="return confirm('Delete this event?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-gray-500 p-3">No events found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<div class="mt-4">
    {{ $data->links() }}
</div>

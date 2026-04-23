<style>
.table-container {
    max-height: 90vh;
    overflow: auto;
    position: relative;
}

.sticky-header th {
    position: sticky;
    top: 0;
    background-color: #e5e7eb;
    z-index: 10;
    box-shadow: 0 2px 2px -1px rgba(0,0,0,0.4);
}

.dark .sticky-header th {
    background-color: #374151;
}

.sticky-column {
    position: sticky;
    left: 0;
    background-color: white;
    z-index: 5;
    box-shadow: 2px 0 2px -1px rgba(0,0,0,0.4);
}

.dark .sticky-column {
    background-color: #1f2937;
}

.sticky-header .sticky-column {
    z-index: 15;
    background-color: #e5e7eb;
}

.dark .sticky-header .sticky-column {
    background-color: #374151;
}

.table {
    border-collapse: separate;
    border-spacing: 0;
}
</style>

<div class="preview">
    <div class="table-container overflow-x-auto">

        <table class="table">
            <thead class="sticky-header">
                <tr class="bg-gray-200">

                    <th class="border p-2 text-center">#ID</th>

                    <th class="border p-2 sticky-column whitespace-nowrap">
                        Interest Name
                    </th>

                    <th class="border p-2 text-center">Status</th>

                    <th class="border p-2 text-center">Admin</th>

                    <th class="border p-2 text-center">Created At</th>

                    <th class="border p-2 text-center">Actions</th>

                </tr>
            </thead>

            <tbody>
                @forelse($data as $index => $item)
                <tr>

                    <!-- ID -->
                    <td class="border p-2 text-center">
                        {{ $index + 1 }}
                    </td>

                    <!-- Interest Name -->
                    <td class="border p-2 sticky-column whitespace-nowrap">
                        {{ $item->interest_name }}
                    </td>

                    <!-- Status -->
                    <td class="border p-2 text-center">
                        @if($item->status == 1)
                            <span class="text-green-600 font-semibold">Active</span>
                        @else
                            <span class="text-red-600 font-semibold">Inactive</span>
                        @endif
                    </td>

                    <!-- Admin -->
                    <td class="border p-2 text-center">
                        {{ $item->admin->name ?? 'N/A' }}
                    </td>

                    <!-- Created At -->
                    <td class="border p-2 text-center">
                        {{ $item->created_at ? $item->created_at->format('d M Y h:i A') : '-' }}
                    </td>

                    <!-- Actions -->
                    <td class="border p-2 text-center">

                        <a href="{{ route('interests.edit', $item->id) }}"
                           class="btn btn-sm btn-warning">
                           Edit
                        </a>

                        <form action="{{ route('interests.destroy', $item->id) }}"
                              method="POST"
                              class="inline-block"
                              onsubmit="return confirm('Delete this interest?')">

                            @csrf
                            @method('DELETE')

                            <button class="btn btn-sm btn-danger">
                                Delete
                            </button>
                        </form>

                    </td>

                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-gray-500 p-3">
                        No Interests Found
                    </td>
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
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">

<style>
.table-container {
    max-height: 90vh;
    overflow: auto;
    position: relative;
}

/* Sticky Header */
.sticky-header th {
    position: sticky;
    top: 0;
    background-color: #e5e7eb;
    z-index: 20;
}

/* Sticky Column */
.sticky-column {
    position: sticky;
    left: 0;
    background-color: white;
    z-index: 10;
}

/* Table Styling */
.table {
    border-collapse: separate;
    border-spacing: 0;
    width: 100%;
}
</style>

<!-- Profession Table -->
<div class="preview">
    <div class="table-container">

        <table class="table table-bordered">
            <thead class="sticky-header">
                <tr>
                    <th class="p-2 text-center">ID</th>
                    <th class="p-2 sticky-column">Reason Name</th>
                    <th class="p-2 text-center">Status</th>
                    <th class="p-2 text-center">Created By</th>
                    <th class="p-2 text-center">Updated At</th>
                    <th class="p-2 text-center">Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse($data as $index => $reason)
                <tr>

                    <!-- ID -->
                    <td class="p-2 text-center">
                        {{ $data->firstItem() + $index }}
                    </td>

                    <!-- Reason Name -->
                    <td class="p-2 sticky-column">
                        {{ $reason->reason_name }}
                    </td>

                    <!-- Status -->
                    <td class="p-2 text-center">
                        @if($reason->status == 1)
                            <span class="text-success fw-bold">Active</span>
                        @else
                            <span class="text-danger fw-bold">Inactive</span>
                        @endif
                    </td>

                    <!-- Admin -->
                    <td class="p-2 text-center">
                        {{ ($reason->admin)->username ?? 'N/A' }}
                    </td>
                    <td class="p-2 text-center">
                        {{ ($reason->updated_at)->format('d-m-y') ?? 'N/A' }}
                    </td>

                    <!-- Action -->
                    <td class="p-2 text-center">

                        <!-- Edit -->
                        <a href="{{ route('reason.edit', $reason->id) }}" 
                           class="btn btn-sm btn-warning me-2" 
                           title="Edit Reason">
                            <i class="fa fa-pen text-white"></i>
                        </a>

                        <!-- Delete (FIXED) -->

                            <form action="{{ route('reason.destroy', $reason->id) }}" method="POST" class="inline-block ml-1" onsubmit="return confirm('Are you sure, delete this reason?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button>
                        </form>

                    </td>

                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-muted p-3">
                        No Reasons Found
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

    </div>
</div>

<!-- Pagination -->
<div class="mt-3">
    {{ $data->links() }}
</div>


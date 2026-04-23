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
  <!-- Use table-container instead of overflow-x-auto alone -->
  <div class="table-container overflow-x-auto">
    <table id="postTable" class="table w-full">
      <thead class="sticky-header">
        <tr class="bg-gray-200">
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">#</th>
          <th class="border p-2 dark:border-dark-5 whitespace-nowrap sticky-column">Question</th>
          <th class="border p-2 dark:border-dark-5 whitespace-nowrap">Neighborhood</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Start Date</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">End Date</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Status</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Created By</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Votes</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Created At</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($polls as $index => $poll)
        <tr>
          <td class="border p-2 text-center">{{ $index + 1 }}</td>
          <td class="border p-2 sticky-column">{{ $poll->question }}</td>
          <td class="border p-2">{{ $poll->neighborhood->name ?? '-' }}</td>
          <td class="border p-2 whitespace-nowrap">{{ $poll->start_date->format('d M, Y') }}</td>
          <td class="border p-2 whitespace-nowrap">{{ $poll->end_date->format('d M, Y') }}</td>
          <td class="border p-2 whitespace-nowrap">
            @if(now()->lt($poll->start_date))
              <span class="badge bg-secondary">Upcoming</span>
            @elseif(now()->gt($poll->end_date))
              <span class="badge bg-danger">Ended</span>
            @else
              <span class="badge bg-success">Running</span>
            @endif
          </td>
          <td class="border p-2 whitespace-nowrap">
            {{ $poll->user->name ?? 'N/A' }}
          </td>
          <td class="border p-2 text-center whitespace-nowrap">{{ $poll->votes()->count() }}</td>
          <td class="border p-2 whitespace-nowrap">{{ $poll->created_at->format('d M, Y h:i A') }}</td>
          <td class="border p-2 whitespace-nowrap">
            <a href="{{ route('admin.poll.view', $poll->id) }}" class="text-theme-1">
              <i data-feather="eye" class="w-4 h-4 mr-1"></i>View
            </a>
            <form action="{{ route('admin.poll.delete', $poll->id) }}" method="POST" style="display:inline;">
              @csrf
              @method('DELETE')
              <button class="btn btn-sm btn-danger" onclick="return confirm('Delete this poll?')">Delete</button>
            </form>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="10" class="text-center">No records found.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-4">
    {{ $polls->links() }}
</div>
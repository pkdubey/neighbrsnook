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
<div class="table-container overflow-x-auto">
  <table id="groupTable" class="table w-full">
    <thead class="sticky-header">
      <tr class="bg-gray-200">
        <th class="border p-2 text-center whitespace-nowrap">#</th>
        <th class="border p-2 whitespace-nowrap sticky-column">Group Name</th>
        <th class="border p-2 whitespace-nowrap">Created By</th>
        <th class="border p-2 text-center whitespace-nowrap">Join Type</th>
        <th class="border p-2 text-center whitespace-nowrap">Neighborhood</th>
        <th class="border p-2 text-center whitespace-nowrap">Members</th>
        <th class="border p-2 text-center whitespace-nowrap">Created At</th>
        <th class="border p-2 text-center whitespace-nowrap">Action</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($groups as $key => $group)
      <tr class="bg-white border-b">
        <td class="border p-2 text-center whitespace-nowrap">{{ $key + 1 }}</td>
        <td class="border p-2 whitespace-nowrap">{{ $group->name }}</td>
        <td class="border p-2 whitespace-nowrap">
          {{ $group->creator->name ?? '-' }} 
        </td>
        <td class="border p-2 text-center capitalize whitespace-nowrap">{{ $group->join_type }}</td>
        <td class="border p-2 whitespace-nowrap">{{ $group->neighborhood->name ?? '-' }}</td>
        <td class="border p-2 text-center whitespace-nowrap">
          <button onclick="openModal({{ $group->id }})" class="text-blue-600 underline">
            {{ $group->members->count() }} Members
          </button>
          <!-- modal markup omitted for brevity -->
        </td>
        <td class="border p-2 text-center whitespace-nowrap">{{ $group->created_at->format('d M Y') }}</td>
        <td class="border p-2 text-center whitespace-nowrap">
          <a href="{{ route('group.view', $group->id) }}" class="text-theme-1">
            <i data-feather="eye" class="w-4 h-4 mr-1"></i> View
          </a>
        </td>
      </tr>
      @endforeach
    </tbody>
  </table>
</div>

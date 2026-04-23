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
    <table class="table w-full">
      <thead class="sticky-header bg-gray-100 font-semibold">
        <tr class="text-gray-800">
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">#</th>
          <th class="border p-2 dark:border-dark-5 whitespace-nowrap sticky-column">Product Title</th>
          <th class="border p-2 dark:border-dark-5 whitespace-nowrap">Neighborhood</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Stock</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Sale Type</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Price</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Category</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">IMG Count</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Created By</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Seller Name</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Created At</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Updated At</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Status</th>
          <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Actions</th>
        </tr>
      </thead>
      <tbody>
        @foreach($products as $index => $p)
        <tr>
          <td class="border p-2 text-center">{{ $index + 1 }}</td>
          <td class="border p-2 sticky-column">{{ $p->p_title }}</td>
          <td class="border p-2">{{ $p->neighborhood->name ?? 'N/A' }}</td>
          <td class="border p-2 text-center">{{ $p->p_quantity }}</td>
          <td class="border p-2 text-center">{{ ucfirst($p->sale_type) }}</td>
          <td class="border p-2 text-center">₹{{ $p->sale_price }}</td>
          <td class="border p-2">{{ $p->category->name ?? 'N/A' }}</td>
          <td class="border p-2 text-center">{{ $p->images->count() }}</td>
          <td class="border p-2 text-center">{{ $p->user->id }}</td>
          <td class="border p-2">{{ $p->user->name ?? 'N/A' }}</td>
          <td class="border p-2 text-center whitespace-nowrap">
            {{ \Carbon\Carbon::parse($p->created_at)->format('d-m-Y H:i:s') }}
          </td>
          <td class="border p-2 text-center whitespace-nowrap">
            {{ \Carbon\Carbon::parse($p->updated_at)->format('d-m-Y H:i:s') }}
          </td>
          <td class="border p-2 text-center">
            <span class="px-2 py-1 rounded {{ $p->p_status ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
              {{ $p->p_status ? 'Active' : 'Inactive' }}
            </span>
          </td>
          <td class="border p-2 text-center whitespace-nowrap">
            <a href="{{ route('admin.marketplace.products.view', $p->id ) }}" class="btn btn-sm btn-info">👁️ View</a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>

    <div class="mt-4">
      {{ $products->links() }}
    </div>
  </div>
</div>

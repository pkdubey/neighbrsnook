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

<table id="userTable" class="table">
    <thead class="sticky-header">
        <tr class="bg-gray-200">
            <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header sticky-column">#</th>
            <th class="border p-2 dark:border-dark-5 whitespace-nowrap sticky-header sticky-column">Business_Name</th>
            <th class="border p-2 dark:border-dark-5 whitespace-nowrap">Owner_Name</th>
			<th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Status</th>
            <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Action</th>
            <th class="border p-2 dark:border-dark-5 whitespace-nowrap">Category</th>
            <th class="border p-2 dark:border-dark-5 whitespace-nowrap">Neighborhood</th>
            <th class="border p-2 dark:border-dark-5 whitespace-nowrap">City</th>
            <th class="border p-2 dark:border-dark-5 whitespace-nowrap">Weekly Off(s)</th>
			<th class="border p-2 dark:border-dark-5 whitespace-nowrap">Media</th>
			<th class="border p-2 dark:border-dark-5 whitespace-nowrap">Documents</th>
			<th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Created_at</th>
            <th class="border p-2 dark:border-dark-5 text-center whitespace-nowrap">Updated_at</th>            
        </tr>
    </thead>
    <tbody>
        @foreach ($datas as $key => $biz)
        <tr class="bg-white border p-2">
            <td class="border p-2 text-center whitespace-nowrap sticky-column">{{ $key + 1 }}</td>
            <td class="border p-2 whitespace-nowrap sticky-column">{{ $biz->name }}</td>
            <td class="border p-2 whitespace-nowrap text-theme-1">{{ $biz->user->name ?? '' }}</td>
			<td class="border p-2 text-center whitespace-nowrap px-4 py-2">
                @if($biz->status == 1)
                <span class="text-theme-9">Active</span>
                @else
                <span class="text-theme-6">Pending</span>
                @endif
            </td>
            <td class="border p-2 text-center whitespace-nowrap">
                <a href="{{ route('business.view', $biz->id) }}" class="text-theme-1">
                    <i data-feather="eye" class="w-4 h-4 mr-1"></i> View
                </a>
            </td>
            <td class="border p-2 whitespace-nowrap">{{ $biz->category->title ?? '-' }}</td>
            <td class="border p-2 whitespace-nowrap">{{ $biz->neighborhood->name ?? '-' }}</td>
            <td class="border p-2 whitespace-nowrap">{{ $biz->city->name ?? '-' }}</td>
            <td class="border p-2 whitespace-nowrap">
                @if($biz->weeklyOffs->count())
                {{ $biz->weeklyOffs->pluck('day_of_week')->implode(', ') }}
                @else
                <span class="text-gray-500">N/A</span>
                @endif
            </td>
			<td class="border p-2 whitespace-nowrap">
				<strong>Images:</strong> {{ $biz->file_stats['images']['count'] }} <br>
				<strong>Size:</strong> {{ $biz->file_stats['images']['size_mb'] > 0 ? $biz->file_stats['images']['size_mb'] . ' MB' : 'N/A' }}
			</td>
			<td class="border p-2 whitespace-nowrap">
				<strong>Documents:</strong> {{ $biz->file_stats['documents']['count'] }} <br>
				<strong>Size:</strong> {{ $biz->file_stats['documents']['size_mb'] > 0 ? $biz->file_stats['documents']['size_mb'] . ' MB' : 'N/A' }}
			</td>
			<td class="border p-2 text-center whitespace-nowrap">{{ $biz->created_at?->format('d-m-Y H:i:s') ?? null}}</td>
			<td class="border p-2 text-center whitespace-nowrap">{{ $biz->updated_at?->format('d-m-Y H:i:s') ?? null}}</td>            
        </tr>
        @endforeach
    </tbody>
</table>
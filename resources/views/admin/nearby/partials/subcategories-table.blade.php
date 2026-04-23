<table class="table table-report -mt-2">
    <thead>
        <tr>
            <th class="whitespace-nowrap">ID</th>
            <th class="whitespace-nowrap">Icon</th>
            <th class="whitespace-nowrap">Category</th>
            <th class="whitespace-nowrap">Name</th>
            <th class="whitespace-nowrap">Slug</th>
            <th class="whitespace-nowrap">Status</th>
            <th class="whitespace-nowrap">Created By</th>
            <th class="whitespace-nowrap">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($subcategories as $subcategory)
        <tr class="intro-x">
            <td class="w-10">{{ $subcategory->id }}</td>
            <td class="w-20">
                @if($subcategory->icon)
                    <img src="{{ $subcategory->icon_url }}" alt="{{ $subcategory->name }}" class="w-10 h-10 object-cover rounded">
                @else
                    <div class="w-10 h-10 bg-gray-200 rounded flex items-center justify-center text-gray-500">
                        <i data-feather="image" class="w-5 h-5"></i>
                    </div>
                @endif
            </td>
            <td>
                <span class="px-2 py-1 bg-blue-100 text-blue-600 rounded-full text-xs">
                    {{ $subcategory->category?->name ?? 'N/A' }}
                </span>
            </td>
            <td>
                <span class="font-medium">{{ $subcategory->name }}</span>
                @if($subcategory->synonyms)
                    <div class="text-gray-600 text-xs mt-0.5">
                        <span class="font-medium">Synonyms:</span> {{ implode(', ', array_slice($subcategory->synonym_array, 0, 2)) }}
                    </div>
                @endif
            </td>
            <td>{{ $subcategory->slug }}</td>
            <td>
                @if($subcategory->status)
                    <span class="text-theme-9 status-badge">Active</span>
                @else
                    <span class="text-theme-6 status-badge">Inactive</span>
                @endif
            </td>
            <td>{{ $subcategory->creator?->username ?? 'N/A' }}</td>
            <td class="table-report__action">
                <div class="flex justify-center items-center">
                    <a class="flex items-center mr-3" href="{{ route('nearby.subcategories.edit', $subcategory->id) }}">
                        <i data-feather="check-square" class="w-4 h-4 mr-1"></i> Edit
                    </a>
                    <a class="flex items-center mr-3 toggle-status" href="{{ route('nearby.subcategories.toggle', $subcategory->id) }}">
                        <i data-feather="power" class="w-4 h-4 mr-1"></i> 
                        {{ $subcategory->status ? 'Deactivate' : 'Activate' }}
                    </a>
                    <a class="flex items-center text-theme-6 delete-subcategory" href="{{ route('nearby.subcategories.destroy', $subcategory->id) }}">
                        <i data-feather="trash-2" class="w-4 h-4 mr-1"></i> Delete
                    </a>
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="8" class="text-center py-5 text-gray-500">
                <i data-feather="folder" class="w-12 h-12 mx-auto mb-3"></i>
                <p>No subcategories found</p>
            </td>
        </tr>
        @endforelse
    </tbody>
</table>
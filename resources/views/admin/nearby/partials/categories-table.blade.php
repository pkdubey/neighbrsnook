<table class="table table-report -mt-2">
    <thead>
        <tr>
            <th class="whitespace-nowrap">ID</th>
            <th class="whitespace-nowrap">Icon</th>
            <th class="whitespace-nowrap">Name</th>
            <th class="whitespace-nowrap">Slug</th>
            <th class="whitespace-nowrap">Subcategories</th>
            <th class="whitespace-nowrap">Status</th>
            <th class="whitespace-nowrap">Created By</th>
            <th class="whitespace-nowrap">Created At</th>
            <th class="whitespace-nowrap">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($categories as $category)
        <tr class="intro-x">
            <td class="w-10">{{ $category->id }}</td>
            <td class="w-20">
                @if($category->icon)
                    <img src="{{ $category->icon_url }}" alt="{{ $category->name }}" class="w-10 h-10 object-cover rounded">
                @else
                    <div class="w-10 h-10 bg-gray-200 rounded flex items-center justify-center text-gray-500">
                        <i data-feather="image" class="w-5 h-5"></i>
                    </div>
                @endif
            </td>
            <td>
                <a href="#" class="font-medium whitespace-nowrap">{{ $category->name }}</a>
                @if($category->synonyms)
                    <div class="text-gray-600 text-xs mt-0.5">
                        <span class="font-medium">Synonyms:</span> {{ implode(', ', array_slice($category->synonym_array, 0, 3)) }}
                        @if(count($category->synonym_array) > 3)
                            <span class="text-blue-600">+{{ count($category->synonym_array) - 3 }} more</span>
                        @endif
                    </div>
                @endif
            </td>
            <td>{{ $category->slug }}</td>
            <td>
                <span class="px-2 py-1 bg-blue-100 text-blue-600 rounded-full text-xs">
                    {{ $category->subcategories->count() }}
                </span>
            </td>
            <td>
                @if($category->status)
                    <span class="text-theme-9 status-badge">Active</span>
                @else
                    <span class="text-theme-6 status-badge">Inactive</span>
                @endif
            </td>
            <td>{{ $category->creator?->username ?? 'N/A' }}</td>
            <td>{{ $category->created_at->format('d M Y') }}</td>
            <td class="table-report__action">
                <div class="flex justify-center items-center">
                    <a class="flex items-center mr-3" href="{{ route('nearby.categories.edit', $category->id) }}">
                        <i data-feather="check-square" class="w-4 h-4 mr-1"></i> Edit
                    </a>
                    <a class="flex items-center mr-3 toggle-status" href="{{ route('nearby.categories.toggle', $category->id) }}" data-toggle="tooltip" title="{{ $category->status ? 'Deactivate' : 'Activate' }}">
                        <i data-feather="power" class="w-4 h-4 mr-1"></i> 
                        {{ $category->status ? 'Deactivate' : 'Activate' }}
                    </a>
                    <a class="flex items-center text-theme-6 delete-category" href="{{ route('nearby.categories.destroy', $category->id) }}" data-toggle="tooltip" title="Delete">
                        <i data-feather="trash-2" class="w-4 h-4 mr-1"></i> Delete
                    </a>
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center py-5 text-gray-500">
                <i data-feather="folder" class="w-12 h-12 mx-auto mb-3"></i>
                <p>No categories found</p>
            </td>
        </tr>
        @endforelse
    </tbody>
</table>
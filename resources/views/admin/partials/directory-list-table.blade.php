<table class="w-full text-sm border border-gray-300">
    <thead class="bg-gray-100">
        <tr>
            <th class="p-2 border">#</th>
            <th class="p-2 border">Name</th>
            <th class="p-2 border">Category</th>
            <th class="p-2 border">Contact</th>
            <th class="p-2 border">Neighborhoods</th>
              <th class="p-2 border">Created_at</th>
                   <th class="p-2 border">Updated_at</th>
            <th class="p-2 border">Action</th>
            <th class="p-2 border">Delete</th>
        </tr>
    </thead>
    <tbody>
        @forelse($directories as $index => $directory)
        <tr>
            <td class="p-2 border text-center">{{ $loop->iteration }}</td>
            <td class="p-2 border">{{ $directory->name }}</td>
            <td class="p-2 border">{{ $directory->category->title ?? 'N/A' }}</td>
            <td class="p-2 border">{{ $directory->contact_one }}</td>
            <td class="p-2 border">
                {{ implode(', ', $directory->neighborhoods->pluck('name')->toArray()) }}
            </td>
<td class="p-2 border">{{ $directory->created_at->format('d-m-Y H:i') }}</td>
<td class="p-2 border">
    {{ $directory->updated_at ? $directory->updated_at->format('d-m-Y H:i') : '' }}
</td>


            <td class="p-2 border text-center">
                <a href="{{ route('admin.directory.edit', $directory->id) }}" class="btn btn-sm btn-secondary">✏️ Edit</a>
            </td>
            <td class="p-2 border text-center">
                <form action="{{ route('admin.directory.destroy', $directory->id) }}" method="POST" onsubmit="return confirm('Are you sure?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">🗑️ Delete</button>
                </form>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" class="p-3 text-center text-gray-500">No directories found.</td>
        </tr>
        @endforelse
    </tbody>
</table>

<div class="mt-4">
    {{ $directories->links() }}
</div>

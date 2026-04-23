@extends('admin.layout.app')
@section('content')

<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">🛍️ Marketplace Categories</h2>
		<div class="flex items-center sm:ml-auto mt-3 sm:mt-0 gap-2">
			<a href="{{ route('admin.marketplace.category.form') }}" class="btn btn-primary">+ Add Category</a>
		</div>
    </div>

    <div class="p-5 overflow-x-auto">
        <table class="w-full border border-gray-300 text-sm">
            <thead class="bg-gray-100 font-semibold">
                <tr>
                    <th class="border p-2 w-1/12">#</th>
                    <th class="border p-2 w-2/12">Name</th>
                    <th class="border p-2 w-3/12">Description</th>
                    <th class="border p-2 w-2/12">Image</th>
                    <th class="border p-2 w-1/12">Status</th>
                    <th class="border p-2 w-1/12">Products</th>
                    <th class="border p-2 w-2/12 text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($categories as $index => $item)
                <tr>
                    <td class="border p-2 text-center">{{ $index + 1 }}</td>
                    <td class="border p-2">{{ $item->name }}</td>
                    <td class="border p-2">{{ Str::limit(strip_tags($item->description), 100) }}</td>
                    <td class="border p-2">
                        @if($item->image)
                        <img src="{{ asset('storage/' . $item->image) }}" alt="" class="w-16 h-16 object-cover rounded">
                        @else
                        N/A
                        @endif
                    </td>
                    <td class="border p-2 text-center">
                        <span class="px-2 py-1 rounded {{ $item->status ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                            {{ $item->status ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="border p-2 text-center">{{ $item->products->count() }}</td>
                    <td class="border p-2 text-center">
                        <a href="{{ route('admin.marketplace.category.form', $item->id) }}" class="btn btn-sm btn-secondary">
                            ✏️ Edit
                        </a>
                          <a href="{{ route('admin.marketplace.category.delete', $item->id) }}"
                            onclick="return confirm('Are you sure you want to delete this category?')"
                            class="btn btn-sm btn-danger">
                            🗑️ Delete
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        {{ $categories->links() }}
    </div>
</div>

@endsection
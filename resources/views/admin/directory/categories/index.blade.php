@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5 p-6">
    <h2 class="text-xl font-bold mb-4">📁 Directory Categories</h2>

    <div class="mb-4 text-right">
        <a href="{{ route('admin.directory.categories.form') }}" class="btn btn-primary">➕ Add Category</a>
    </div>

    <table class="w-full text-sm border border-gray-300">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 border text-center w-12">#</th>
                <th class="p-2 border">Title</th>
                <th class="p-2 border text-center">Status</th>
                <th class="p-2 border text-center">Image</th>
                <th class="p-2 border">Created On</th>
                <th class="p-2 border text-center w-32">Update</th>
                <th class="p-2 border text-center w-32">Delete</th>
            </tr>
        </thead>
        <tbody>
            @forelse($categories as $index => $category)
            <tr>
                <td class="p-2 border text-center">{{ $index + 1 }}</td>
                <td class="p-2 border">{{ $category->title }}</td>
                <td class="p-2 border text-center">
                    @if($category->status == 1)
                    <span class="text-green-600 font-semibold">Active</span>
                    @else
                    <span class="text-red-600 font-semibold">Inactive</span>
                    @endif
                </td>
                <td class="p-2 border text-center">
                    @if($category->typeimage)
                    <img src="{{ asset('storage/'.$category->typeimage) }}" class="h-10 w-10 rounded object-cover mx-auto" alt="Category Image">
                    @else
                    <span class="text-gray-400 italic">No Image</span>
                    @endif
                </td>
                <td class="p-2 border">
                    {{ \Carbon\Carbon::parse($category->createdon)->format('d M Y') }}
                </td>
                <td class="p-2 border text-center">
                    <a href="{{ route('admin.directory.categories.form', $category->id) }}" class="btn btn-sm btn-secondary">✏️ Edit</a>
                </td>

                <td class="p-2 border text-center">
                    <form action="{{ route('admin.directory.categories.delete', $category->id) }}" method="POST" onsubmit="return confirm('Are you sure to delete this category?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger">🗑️ Delete</button>
                    </form>
                </td>



            </tr>
            @empty
            <tr>
                <td colspan="6" class="p-4 border text-center text-gray-500">No categories found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
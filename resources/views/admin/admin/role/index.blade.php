@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5 p-6 m-4">
    <h2 class="text-xl font-bold mb-4">🧑‍💼 Role List</h2>
    <a href="{{ route('roles.create') }}" class="btn btn-primary mb-4">Add New</a>

    <table class="w-full text-sm border border-gray-300">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 border">S.No.</th>
                <th class="p-2 border">Role Name</th>
                <th class="p-2 border">Guard</th>
                <th class="p-2 border">Created At</th>
                <th class="p-2 border text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($roles as $index => $role)
            <tr>
                <td class="p-2 border text-center">{{ $index + 1 }}</td>
                <td class="p-2 border">{{ $role->name }}</td>
                <td class="p-2 border">{{ $role->guard_name }}</td>
                <td class="p-2 border">{{ $role->created_at->format('d M Y') }}</td>
                <td class="p-2 border text-center">
                    <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-warning mr-2">Edit</a>
                    <form action="{{ route('roles.delete', $role->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="p-4 border text-center text-gray-500">No roles found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5 p-6 m-4" style="padding: 20px;">
    <h2 class="text-xl font-bold mb-4">🔐 Permissions</h2>
    <a href="{{ route('permissions.create') }}" class="btn btn-primary mb-4">Create Permission</a>

    <table class="w-full text-sm border border-gray-300">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 border">#</th>
                <th class="p-2 border">Module Name</th>
                <th class="p-2 border">Label Name</th>
                <th class="p-2 border text-center">Edit</th>
                <th class="p-2 border text-center">Delete</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($permissions as $key => $permission)
            <tr>
                <td class="p-2 border text-center">{{ $key + 1 }}</td>
                <td class="p-2 border">{{ $permission->module_name }}</td>
                <td class="p-2 border">{{ $permission->label_name }}</td>
                <td class="p-2 border text-center">
                    <a href="{{ route('permissions.edit', $permission->id) }}" class="btn btn-warning">Edit</a>
                </td>
                <td class="p-2 border text-center">
                    <form action="{{ route('permissions.delete', $permission->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this permission?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </td>
            </tr>

            @empty
            <tr>
                <td colspan="4" class="p-4 border text-center text-gray-500">No permissions found.</td>
            </tr>
            @endforelse


        </tbody>

    </table>
    <div class="mt-4">
        {{ $permissions->links() }}
    </div>
</div>
@endsection
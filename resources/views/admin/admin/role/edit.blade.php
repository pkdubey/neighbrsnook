@extends('admin.layout.app')
@section('content')
<div class="intro-y box mt-5 p-5">
    <h2 class="text-lg font-bold mb-4">Edit Role</h2>
    <form method="POST" action="{{ route('roles.update', $role->id) }}">
        @csrf
        @method('PUT')

        <div class="mb-4">
            <label class="form-label">Role Name <span class="text-red-600">*</span></label>
            <input type="text" name="name" value="{{ $role->name }}" class="form-control w-full" required>
        </div>

        <div class="mb-4">
            <label class="form-label">Assign Permissions <span class="text-red-600">*</span></label>

            @php
            $groupedPermissions = $permissions->groupBy('group');
            @endphp

            @foreach($groupedPermissions as $groupName => $groupPermissions)
            <div class="mb-3 border p-3 rounded-lg">
                <h3 class="font-semibold text-base mb-2 text-gray-700">{{ $groupName ?? 'Miscellaneous' }}</h3>

                <div class="grid grid-cols-2 gap-2">
                    @foreach($groupPermissions as $permission)
                    <label class="flex items-center">
                        <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                            {{ in_array($permission->id, $rolePermissions ?? []) ? 'checked' : '' }}
                            class="mr-2">
                        {{ $permission->label_name ?? $permission->name }}
                    </label>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>


        <button type="submit" class="btn btn-primary">Update</button>
        <a href="{{ route('roles.index') }}" class="btn btn-secondary ml-2">Cancel</a>
    </form>
</div>
@endsection
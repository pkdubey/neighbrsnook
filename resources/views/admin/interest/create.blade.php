@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Create Interest</h2>
    </div>

    <div class="modal-body grid grid-cols-12 gap-4 gap-y-3">
        <div class="col-span-12">
            <form method="POST" action="{{ route('roles.store') }}">
                @csrf

                <!-- Interest Name -->
                <div class="mb-4">
                    <label class="form-label">Interest Name <span class="text-red-600">*</span></label>
                    <input type="text" name="name" class="form-control w-full" required>
                </div>

                <!-- Description -->
                <div class="mb-4">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control w-full" rows="3"></textarea>
                </div>

                <!-- Permissions -->
                <div class="mb-4">
                    <label class="form-label">Assign Permissions <span class="text-red-600">*</span></label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($permissions as $permission)
                        <label class="flex items-center text-sm text-gray-700">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" class="mr-2">
                            {{ $permission->label_name }}
                        </label>
                        @endforeach
                    </div>
                </div>

                <!-- Buttons -->
                <div class="mt-5">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('roles.index') }}" class="btn btn-secondary ml-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@extends('admin.layout.app')
@section('content')

<div class="intro-y box mt-3" style="width: 100% !important;">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Edit Permission</h2>
    </div>
    <div class="p-5">
        <form action="{{ route('permissions.update', $permission->id) }}" method="POST">
            @csrf

            <div class="grid grid-cols-2 gap-4">
                <div class="input-form">
                    <label for="name" class="form-label">Module Name</label>
                    <input type="text" name="module_name" class="form-control" value="{{ $permission->module_name }}" required>
                </div>
            </div>

             <div class="grid grid-cols-2 gap-4">
                <div class="input-form">
                    <label for="name" class="form-label">label Name</label>
                    <input type="text" name="module_name" class="form-control" value="{{ $permission->label_name }}" required>
                </div>
            </div>


            <div class="input-form mt-5">
                <button type="submit" class="btn btn-primary w-32">Update</button>
            </div>
        </form>
    </div>
</div>


@endsection

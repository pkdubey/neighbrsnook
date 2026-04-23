@extends('admin.layout.app')
@section('content')
<div class="intro-y box mt-3" style="width: 100% !important;">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Add New Permission</h2>
    </div>
    <div class="p-5">
        <form action="{{ route('permissions.store') }}" method="POST">
            @csrf
            <div class="grid grid-cols-2 gap-4">

                <div class="input-form">
                    <label for="name" class="form-label">Module Name</label>
                    <input type="text" name="module_name" class="form-control" required>
                </div>

                <div class="input-form">
                    <label for="name" class="form-label">Label Name</label>
                    <input type="text" name="label_name" class="form-control" required>
                </div>


                <div class="input-form mt-5">
                    <button type="submit" class="btn btn-primary w-32">Submit</button>
                </div>
        </form>
    </div>
</div>
<script>
    let index = 1;

    function addSubPermission() {
        const container = document.getElementById('sub-permission-container');
        const row = document.createElement('div');
        row.classList.add('flex', 'mb-2');
        row.innerHTML = `
            <input type="text" name="sub_permissions[${index}][name]" class="form-control mr-2" placeholder="Sub Name">
            <input type="text" name="sub_permissions[${index}][slug]" class="form-control" placeholder="Slug">
        `;
        container.appendChild(row);
        index++;
    }
</script>
@endsection
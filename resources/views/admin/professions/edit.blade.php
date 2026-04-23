@extends('admin.layout.app')

@section('content')

<div class="container mt-4">

    <div class="box p-5">

        <form method="POST" action="{{ route('profession.update', $profession->id) }}">
            @csrf

            <h4 class="mb-4">Edit Profession</h4>

            <!-- Profession Name -->
            <div class="mb-3">
                <label class="form-label">Profession Name</label>
                <input type="text"
                    name="profession_name"
                    value="{{ old('profession_name', $profession->profession_name) }}"
                    class="form-control"
                    required>
            </div>

            <!-- Status -->
            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="1" {{ old('status', $profession->status) == 1 ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ old('status', $profession->status) == 0 ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <!-- Buttons -->
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-warning">
                    Update
                </button>
            </div>

        </form>

    </div>

</div>

@endsection 
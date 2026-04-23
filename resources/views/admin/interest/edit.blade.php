@extends('admin.layout.app')

@section('content')

<div class="container mt-4">

    <div class="box p-5">

        <form method="POST" action="{{ route('interests.update', $interest->id) }}">
            @csrf
            @method('PUT')

            <h4 class="mb-4">Edit Interest</h4>

            <!-- Interest Name -->
            <div class="mb-3">
                <label class="form-label">Interest Name</label>
                <input type="text"
                    name="interest_name"
                    value="{{ old('interest_name', $interest->interest_name) }}"
                    class="form-control"
                    required>
            </div>

            <!-- Status -->
            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="1" {{ old('status', $interest->status) == 1 ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ old('status', $interest->status) == 0 ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <!-- Buttons -->
            <div class="d-flex gap-2">
                <a href="" class="btn btn-secondary">
                    Cancel
                </a>

                <button type="submit" class="btn btn-warning">
                    Update
                </button>
            </div>

        </form>

    </div>

</div>

@endsection
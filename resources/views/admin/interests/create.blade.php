@extends('admin.layout.app')

@section('content')

<div class="container mt-4">

    <div class="box p-5">

        <form method="POST" action="{{ route('interests.store') }}">
            @csrf

            <h4 class="mb-4">Create Interest</h4>

            <!-- Interest Name -->
            <div class="mb-3">
                <label class="form-label">Interest Name</label>
                <input type="text"
                    name="interest_name"
                    class="form-control"
                    required>
            </div>

            <!-- Status -->
            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>

            <!-- Buttons -->
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    Save
                </button>
            </div>

        </form>

    </div>

</div>

@endsection
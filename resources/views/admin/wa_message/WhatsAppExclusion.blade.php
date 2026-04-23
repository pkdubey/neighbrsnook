@extends('admin.layout.app')
@section('content')

<div class="intro-y box mt-3" style="width: 100% !important;">

    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">WhatsApp Exclusion</h2>
    </div>

    <div class="p-5">

        {{-- Success Message --}}
        @if(session('success'))
        <div class="alert alert-success mb-3">
            {{ session('success') }}
        </div>
        @endif

        {{-- Validation Errors --}}
        @if ($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Add Number Form --}}
        <div class="card shadow-sm p-4 mb-5">
            <h4 class="mb-3 font-semibold">Add Number to Block List</h4>

            <form action="{{ route('whats_app_exclusion.form') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Mobile Number</label>
                    <input type="text" name="number" class="form-control"
                        value="{{ old('number') }}"
                        placeholder="Enter Mobile Number">
                </div>

                <button type="submit" class="btn btn-primary">
                    Save Number
                </button>
            </form>
        </div>

        {{-- Blocked Numbers List --}}
        <div class="card shadow-sm p-4">
            <h4 class="mb-3 font-semibold">Blocked Numbers List</h4>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Number</th>
                            <th>Added On</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data as $key => $row)
                        <tr>
                            <td>{{ $key + 1 }}</td>
                            <td>{{ $row->number }}</td>
                            <td>{{ $row->created_at->format('d m y h:i A') }}</td>
                            <td>
                                <form action="{{ route('whats_app_exclusion_delete.form') }}" method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this number?')">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $row->id }}">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center">
                                No blocked numbers found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>

    </div>
</div>

@endsection
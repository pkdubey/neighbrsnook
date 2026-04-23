@extends('admin.layout.app')

@section('content')
<div class="intro-y flex flex-col sm:flex-row items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">Sponsor Banners Management</h2>
    <div class="w-full sm:w-auto flex mt-4 sm:mt-0">
        <a href="{{ route('nearby.sponsor-banners.create') }}" class="btn btn-primary shadow-md flex items-center">
            <i data-feather="plus-circle" class="w-4 h-4 mr-2"></i> Add Sponsor Banner
        </a>
    </div>
</div>

<div class="intro-y box p-5 mt-5">
    <form action="{{ route('nearby.sponsor-banners.index') }}" method="GET" class="flex flex-wrap gap-3 mb-5">
        <select name="status" class="form-select w-32">
            <option value="">All Status</option>
            <option value="1" {{ request('status') == '1' ? 'selected' : '' }}>Active</option>
            <option value="0" {{ request('status') == '0' ? 'selected' : '' }}>Inactive</option>
        </select>
        <input type="date" name="start_date" class="form-control w-40" placeholder="Start Date" value="{{ request('start_date') }}">
        <input type="date" name="end_date" class="form-control w-40" placeholder="End Date" value="{{ request('end_date') }}">
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="{{ route('nearby.sponsor-banners.index') }}" class="btn btn-secondary">Reset</a>
    </form>

    <div class="overflow-x-auto">
        <table class="table table-report">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Banner</th>
                    <th>Business</th>
                    <th>Title</th>
                    <th>Date Range</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($banners as $banner)
                <tr>
                    <td>{{ $banner->id }}</td>
                    <td>
                        @if($banner->images->first())
                        <img src="{{ asset('storage/' . $banner->images->first()->image_path) }}" class="w-16 h-16 object-cover rounded">
                        @endif
                    </td>
                    <td>{{ $banner->business->name }}</td>
                    <td>{{ $banner->title }}</td>
                    <td>{{ $banner->start_date->format('d M Y') }} - {{ $banner->end_date->format('d M Y') }}</td>
                    <td>{{ $banner->priority }}</td>
                    <td>
                        <span class="px-2 py-1 rounded text-xs {{ $banner->status ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ $banner->status ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>
                        <div class="flex gap-2">
                            <a href="{{ route('nearby.sponsor-banners.edit', $banner->id) }}" class="btn btn-sm btn-primary">Edit</a>
                            <form action="{{ route('nearby.sponsor-banners.toggle-status', $banner->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-warning">Toggle</button>
                            </form>
                            <form action="{{ route('nearby.sponsor-banners.destroy', $banner->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this banner?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center">No banners found</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $banners->links() }}</div>
</div>
@endsection

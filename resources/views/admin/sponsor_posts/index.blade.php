@extends('admin.layout.app')

@section('content')
    <div class="intro-y box mt-3">
        <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
            <h2 class="font-bold text-2xl text-gray-800">Sponsor Post List</h2>
            <div class="flex items-center sm:ml-auto mt-3 sm:mt-0">
                <a href="{{ route('admin.sponsor-posts.create') }}" class="btn btn-primary mb-3">Create Sponsor Post</a>
            </div>
        </div>
        <div class="preview">
            <div class="overflow-x-auto overflow-y-auto table-container" style="max-height: 600px;">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">#</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Caption</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Company</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Start</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">End</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">View Limit</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">View Count</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Click Limit</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Click Count</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Service Type</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Status</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sponsorPosts as $index => $post)
                            <tr>
                                <td class="border-b">{{ $index + 1 }}</td>
                                <td class="border-b">{{ $post->caption }}</td>
                                <td class="border-b">{{ $post->company_name }}</td>
                                <td class="border-b">{{ $post->start_date }}</td>
                                <td class="border-b">{{ $post->end_date }}</td>
                                <td class="border-b">{{ $post->click_limit ?? 'N/A' }}</td>
                                <td class="border-b">{{ $post->views->count() }}</td>
                                <td class="border-b">{{ $post->click_limit ?? 'N/A' }}</td>
                                <td class="border-b">{{ $post->clicks->count() }}</td>
                                <td class="border-b">{{ $post->service_type ?? 'N/A' }}</td>
                                <td class="border-b">
                                    <span class="badge {{ $post->status ? 'bg-success' : 'bg-danger' }}">
                                        {{ $post->status ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="border-b whitespace-nowrap">
                                    <a href="{{ route('admin.sponsor-posts.edit', $post->id) }}"
                                        class="btn btn-sm btn-warning">Edit</a>

                                    <form action="{{ route('admin.sponsor-posts.destroy', $post->id) }}" method="POST"
                                        style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"
                                            onclick="return confirm('Are you sure to delete?')">Delete</button>
                                    </form>

                                    <form action="{{ route('admin.sponsor-posts.toggleStatus', $post->id) }}"
                                        method="POST" style="display:inline;">
                                        @csrf
                                        <button type="submit"
                                            class="btn btn-sm {{ $post->status ? 'btn-secondary' : 'btn-success' }}">
                                            {{ $post->status ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="border-b text-center">No Sponsor Posts found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

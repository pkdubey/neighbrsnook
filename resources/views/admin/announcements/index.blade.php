@extends('admin.layout.app')

@section('content')
    <div class="intro-y box mt-3">
        <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
            <h2 class="font-bold text-2xl text-gray-800">Announcements List</h2>
            <div class="flex items-center sm:ml-auto mt-3 sm:mt-0">
                <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary mb-3">Create New Announcement</a>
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
                        <tr class="text-gray-800">
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">#</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Title</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Neighborhoods</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Created By</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Status</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Start Date</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">End Date</th>
                            <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($announcements as $announcement)
                            <tr>
                                <td class="border-b">{{ $loop->iteration }}</td>
                                <td class="border-b">{{ $announcement->title }}</td>
                                <td class="border-b">
                                    @foreach ($announcement->neighborhoods as $neigh)
                                        <span class="badge bg-secondary">{{ $neigh->name }}</span>
                                    @endforeach
                                </td>
                                <td class="border-b whitespace-nowrap">{{ $announcement->createdBy->name ?? 'N/A' }}</td>
                                @php
                                    $statusProps = $announcement->status
                                        ? [
                                            'text' => 'Active',
                                            'icon' => 'check-square',
                                            'textClass' => 'text-green-800',
                                            'bgClass' => 'bg-green-100',
                                        ]
                                        : [
                                            'text' => 'Inactive',
                                            'icon' => 'x-circle',
                                            'textClass' => 'text-red-800',
                                            'bgClass' => 'bg-red-100',
                                        ];
                                @endphp

                                <td class="border-b whitespace-nowrap">
                                    <span
                                        class="inline-flex {{ $statusProps['textClass'] }} {{ $statusProps['bgClass'] }} rounded-full">
                                        <i data-feather="{{ $statusProps['icon'] }}" class="w-4 h-4 mr-1"></i>
                                        {{ $statusProps['text'] }}
                                    </span>
                                </td>
                                <td class="border-b whitespace-nowrap">{{ $announcement->start_date }}</td>
                                <td class="border-b whitespace-nowrap">{{ $announcement->end_date }}</td>
                                <td class="border-b whitespace-nowrap">
                                    <a href="{{ route('admin.announcements.edit', $announcement->id) }}"
                                        class="btn btn-sm btn-warning">Edit</a>

                                    <form action="{{ route('admin.announcements.destroy', $announcement->id) }}"
                                        method="POST" style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"
                                            onclick="return confirm('Are you sure to delete?')">Delete</button>
                                    </form>

                                    <form action="{{ route('admin.announcements.toggleStatus', $announcement->id) }}"
                                        method="POST" style="display:inline;">
                                        @csrf
                                        <button type="submit"
                                            class="btn btn-sm {{ $announcement->status ? 'btn-secondary' : 'btn-success' }}">
                                            {{ $announcement->status ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $announcements->links() }}
            </div>
        </div>
    </div>
@endsection

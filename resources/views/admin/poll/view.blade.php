@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">📋 Poll Detail</h2>
        <a href="{{ route('admin.poll.list') }}" class="text-sm text-blue-600 hover:underline">← Back to List</a>
    </div>

    <div class="p-5">
        <div class="grid grid-cols-12 gap-4">
            <!-- Question -->
            <div class="col-span-12">
                <label class="block font-medium text-sm text-gray-700 mb-1">Question</label>
                <div class="form-control w-full">{{ $poll->question }}</div>
            </div>

            <!-- Neighborhood -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Neighborhood</label>
                <div class="form-control w-full">{{ $poll->neighborhood->name ?? 'N/A' }}</div>
            </div>

            <!-- Created By -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Created By</label>
                <div class="form-control w-full">
                    {{ $poll->user->name ?? 'N/A' }}
                </div>
            </div>

            <!-- Start Date -->
            <div class="col-span-12 md:col-span-4">
                <label class="block font-medium text-sm text-gray-700 mb-1">Start Date</label>
                <div class="form-control w-full">{{ $poll->start_date->format('d M, Y') }}</div>
            </div>

            <!-- End Date -->
            <div class="col-span-12 md:col-span-4">
                <label class="block font-medium text-sm text-gray-700 mb-1">End Date</label>
                <div class="form-control w-full">{{ $poll->end_date->format('d M, Y') }}</div>
            </div>

            <!-- Status -->
            <div class="col-span-12 md:col-span-4">
                <label class="block font-medium text-sm text-gray-700 mb-1">Status</label>
                <div class="form-control w-full">
                    @if(now()->lt($poll->start_date))
                    <span class="badge bg-secondary">Upcoming</span>
                    @elseif(now()->gt($poll->end_date))
                    <span class="badge bg-danger">Ended</span>
                    @else
                    <span class="badge bg-success">Running</span>
                    @endif
                </div>
            </div>

            <!-- Created At -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Created At</label>
                <div class="form-control w-full">{{ $poll->created_at->format('d M, Y h:i A') }}</div>
            </div>

            <!-- Vote Count -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Total Votes</label>
                <div class="form-control w-full">{{ $poll->votes->count() }}</div>
            </div>

            <!-- Options -->
            <div class="col-span-12 mt-4">
                <label class="block font-medium text-sm text-gray-700 mb-2">Poll Options</label>
                <div class="overflow-x-auto">
                    <table class="table table-bordered w-full text-sm">
                        <thead>
                            <tr>
                                <th class="border-b-2 whitespace-nowrap">#</th>
                                <th class="border-b-2 whitespace-nowrap">Option</th>
                                <th class="border-b-2 whitespace-nowrap">Votes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($poll->options as $index => $option)
                            <tr>
                                <td class="border">{{ $index + 1 }}</td>
                                <td class="border">{{ $option->option_text }}</td>
                                <td class="border">{{ $option->votes->count() }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center">No options found.</td>
                            </tr>
                            @endforelse


                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Votes List -->
            <div class="col-span-12 mt-8">
                <label class="block font-medium text-sm text-gray-700 mb-2">👥 Votes</label>
                <div class="overflow-x-auto">
                    <table class="table table-bordered w-full text-sm">
                        <thead class="bg-gray-100 font-semibold">
                            <tr>
                                <th class="border p-2">#ID</th>
                                <th class="border p-2">User ID</th>
                                <th class="border p-2">User Name</th>
                                <th class="border p-2">Option Voted</th>
                                <th class="border p-2">Voted At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($poll->votes as $index => $vote)
                            <tr>
                                 <td class="border">{{ $index + 1 }}</td>
                                 <td class="border p-2">{{ $vote->user->id }}</td>
                                <td class="border p-2">
                                    {{ $vote->user->name ?? 'N/A' }}
                                </td>
                                <td class="border p-2">{{ $vote->option->option_text ?? '-' }}</td>
                                <td class="border p-2 text-sm">{{ $vote->created_at->format('d M, Y h:i A') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="border p-2 text-center text-gray-500">No votes found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>


            <div class="col-span-12 mt-4">
                <label class="block font-medium text-sm text-gray-700 mb-2">Delete Poll</label>
                <form action="{{ route('admin.poll.delete', $poll->id) }}" method="POST" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-danger" onclick="return confirm('Delete this poll?')">Delete</button>
                </form>
            </div>

        </div>
    </div>
</div>
@endsection
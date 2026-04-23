@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3 w-full">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">WhatsApp Non-Registered Message Status</h2>
             <a href="{{ route('admin.exportUsers', request()->only('status')) }}"
                class="ml-3 btn box flex items-center text-gray-700 dark:text-gray-300">
                <img src="https://img.icons8.com/?size=100&id=117561&format=png&color=000000"
                    alt="Excel Icon" class="w-4 h-4 mr-2">Excel
            </a>
    </div>




    <div class="p-4">
        <!-- Filter -->
        <form method="GET" action="{{ url()->current() }}" class="flex space-x-4 mb-4 items-center">
            <label for="status" class="text-gray-700">Filter by Status:</label>
            <select name="status" id="status" onchange="this.form.submit()" class="form-select w-40">
                <option value="">All</option>
                <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}>Sent</option>
                <option value="delivered" {{ request('status') == 'delivered' ? 'selected' : '' }}>Delivered</option>
                <option value="read" {{ request('status') == 'read' ? 'selected' : '' }}>Read</option>
                <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>

            </select>
        </form>
   
        <div class="text-gray-700 font-medium">
            Showing <span class="font-bold">{{ $fidata->total() }}</span> non-registered users
            @if(request('status'))
            with status <span class="font-bold">{{ ucfirst(request('status')) }}</span>
            @endif

            
        </div>

        <!-- Main Table -->
        <div class="overflow-x-auto">
            <table class="table w-full border">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="border px-2 py-1 text-center">#</th>
                        <th class="border px-2 py-1 text-center">Name</th>
                        <th class="border px-2 py-1 text-center">Phone</th>
                        <th class="border px-2 py-1 text-center">Created</th>
                        <th class="border px-2 py-1 text-center">Latest Status</th>
                        <th class="border px-2 py-1 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($fidata as $index => $user)
                    <tr>
                        <td class="border text-center">{{ $index + 1 }}</td>
                        <td class="border text-center">{{ $user->name ?? 'Unknown' }}</td>
                        <td class="border text-center">{{ $user->phone }}</td>
                        <td class="border text-center">
                            {{ \Carbon\Carbon::parse($user->created_at)->format('d/m/Y H:i:s') }}
                        </td>
                        <td class="border text-center">
                            {{ ucfirst($user->latestStatus->status ?? '-') }}
                        </td>
                        <td class="border text-center">
                            <button type="button"
                                onclick="document.getElementById('details-{{ $user->id }}').classList.toggle('hidden')"
                                class="btn btn-primary">
                                View Latest Status
                            </button>
                        </td>
                    </tr>

                    <tr id="details-{{ $user->id }}" class="hidden bg-gray-50">
                        <td colspan="6" class="p-2">
                            @if($user->latestStatus)
                            <table class="table w-full text-sm">
                                <thead class="bg-gray-200">
                                    <tr>
                                        <th class="border px-2 py-1 text-center">Wamid</th>
                                        <th class="border px-2 py-1 text-center">Status</th>
                                        <th class="border px-2 py-1 text-center">Created</th>
                                        <th class="border px-2 py-1 text-center">Raw Payload</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="border text-center">{{ $user->wamid }}</td>
                                        <td class="border text-center">{{ ucfirst($user->latestStatus->status) }}</td>
                                        <td class="border text-center">
                                            {{ \Carbon\Carbon::parse($user->latestStatus->created_at)->format('d/m/Y H:i:s') }}
                                        </td>
                                        <td class="border">
                                            <pre class="text-xs bg-gray-100 p-1 rounded overflow-x-auto">{{ Str::limit($user->latestStatus->raw_payload, 150) }}</pre>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            @else
                            <p class="text-center text-gray-500">No status found</p>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-gray-500 py-4">No non-registered users found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $fidata->links() }}
        </div>
    </div>
</div>
@endsection
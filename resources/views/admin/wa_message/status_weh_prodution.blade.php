@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3 w-full">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">WhatsApp Message Status</h2>
    </div>

    <div class="p-2" id="responsive-table">
        <div class="preview">
            <div class="overflow-x-auto">
                <form method="GET" action="{{ url()->current() }}" class="p-4 flex space-x-4 items-center">
                    <label for="status" class="text-gray-700">Filter by Status:</label>
                    <select name="status" id="status" onchange="this.form.submit()" class="form-select w-40">
                        <option value="">All</option>
                        <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}>Sent</option>
                        <option value="delivered" {{ request('status') == 'delivered' ? 'selected' : '' }}>Delivered</option>
                        <option value="read" {{ request('status') == 'read' ? 'selected' : '' }}>Read</option>
                        <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </form>
                <!-- First Table: WhatsApp Message Status -->
                <table id="messageTable" class="table">
                    <thead class="sticky-header">
                        <tr class="bg-gray-200">
                            <th class="border-b-2 text-center whitespace-nowrap">#</th>
                            <th class="border-b-2 text-center whitespace-nowrap">Number</th>
                            <th class="border-b-2 text-center whitespace-nowrap">Status</th>
                            <th class="border-b-2 text-center whitespace-nowrap">Name</th>
                            <th class="border-b-2 text-center whitespace-nowrap">Message Count</th>
                            <th class="border-b-2 text-center whitespace-nowrap">User Created At</th>
                            <th class="border-b-2 text-center whitespace-nowrap">Type</th>
                            <th class="border-b-2 text-center whitespace-nowrap">Update Time</th>
                            <th class="border-b-2 text-center whitespace-nowrap">Created at</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fidata as $index => $item)
                        <tr class="bg-white border-b">
                            <td class="border px-4 py-2 text-center">
                                {{ $loop->iteration + ($fidata->currentPage() - 1) * $fidata->perPage() }}
                            </td>

                            <td class="border-b text-center whitespace-nowrap">{{ $item['phone'] }}</td>
                            <td class="border-b text-center whitespace-nowrap">{{ $item['status'] }}</td>
                            <td class="border-b text-center whitespace-nowrap">{{ $item['name'] }}</td>
                                    <td class="border-b text-center whitespace-nowrap">{{ $item['m_count'] }}</td>
                            <td class="border-b text-center whitespace-nowrap">
                            {{ \Carbon\Carbon::parse($item['user_created'])->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="border-b text-center whitespace-nowrap">{{ $item['type'] }}</td>
                            <td class="border-b text-center whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($item['created_at'])->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="border-b text-center whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($item['updated_at'])->format('d/m/Y H:i:s') }}
                            </td>


                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center text-gray-500 py-4">No messages found.</td>
                        </tr>
                        @endforelse


                    </tbody>
                </table>

                <!-- Pagination Links -->
                <div class="mt-4">
                    {{ $fidata->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
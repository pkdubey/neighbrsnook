@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3 w-full">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">WhatsApp Message Status</h2>
    </div>

    <div class="p-2" id="responsive-table">
        <div class="preview">
            <div class="overflow-x-auto">
                <!-- First Table: WhatsApp Message Status -->
                <table id="messageTable" class="table">
                    <thead class="sticky-header">
                        <tr class="bg-gray-200">
                            <th class="border-b-2 text-center whitespace-nowrap">#</th>
                           
                            <th class="border-b-2 text-center whitespace-nowrap">Number</th>
                            <th class="border-b-2 text-center whitespace-nowrap">Status</th>
                            <th class="border-b-2 text-center whitespace-nowrap">Update Time</th>
                            <th class="border-b-2 text-center whitespace-nowrap">Created at</th>
                            <th class="border-b-2 text-center whitespace-nowrap">Type</th>
                        
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($results as $result)
                        <tr class="bg-white border-b">
                            <td class="border px-4 py-2 text-center">{{ $loop->iteration + ($results->currentPage() - 1) * $results->perPage() }}</td>
                          
                            <td class="border-b text-center whitespace-nowrap">{{ $result['phone'] }}</td>
                            <td class="border-b text-center whitespace-nowrap">
                                {{ $result['status'] ?? 'error' }}
                            </td>
                            <td class="border-b text-center whitespace-nowrap">{{ $result['updated_at'] }}</td>
                            <td class="border-b text-center whitespace-nowrap">{{ $result['created_at'] }}</td>
                            <td class="border-b text-center whitespace-nowrap">{{ $result['type'] }}</td>
                        
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-4 py-2 text-center text-gray-500">No messages sent yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- Pagination Links -->
                <div class="mt-4">
                    {{ $results->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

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
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">#</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Name</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Number</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Status</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Message ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($results as $result)
                        <tr class="bg-white border-b">
                            <td class="border border-gray-300 px-4 py-2 sticky-column">{{ $loop->iteration }}</td>
                            <td class="border-b text-center whitespace-nowrap">{{ $result['name'] }}</td>
                            <td class="border-b text-center whitespace-nowrap">{{ $result['number'] }}</td>
                            <td class="border-b text-center whitespace-nowrap">
                                {{ $result['response']['messages'][0]['message_status'] ?? 'error' }}
                            </td>
                            <td class="border-b text-center whitespace-nowrap">
                                {{ $result['response']['messages'][0]['id'] ?? '-' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-2 text-center text-gray-500">No messages sent yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- Error Section -->
                <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
                    <h2 class="font-bold text-2xl text-gray-800">WhatsApp Message Error</h2>
                </div>

                <!-- Second Table: WhatsApp Message Errors -->
                <table id="errorTable" class="table">
                    <thead class="sticky-header">
                        <tr class="bg-gray-200">
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">#</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Name</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Number</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($errorList as $result)
                        <tr class="bg-white border-b">
                            <td class="border border-gray-300 px-4 py-2 sticky-column">{{ $loop->iteration }}</td>
                            <td class="border-b text-center whitespace-nowrap">{{ $result['name'] }}</td>
                            <td class="border-b text-center whitespace-nowrap">{{ $result['number'] }}</td>
                            <td class="border-b text-center whitespace-nowrap">Error (Number is Not Valid)</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-4 py-2 text-center text-gray-500">No errors found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>


   
</div>
@endsection
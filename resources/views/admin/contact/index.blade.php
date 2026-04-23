@extends('admin.layout.app')

@section('content')
    <div class="intro-y box mt-5 p-6 m-4" style="padding: 20px;">
        <h2 class="text-xl font-bold mb-4">🚨 Contacts Lists</h2>

        <style>
            .sticky-column {
                position: sticky;
                left: 0;
                background-color: #f9fafb;
                /* bg-gray-50 */
                z-index: 10;
            }

            .sticky-header {
                position: sticky;
                left: 0;
                background-color: #f3f4f6;
                /* bg-gray-100 */
                z-index: 20;
            }

            /* Add shadow for better visibility when scrolling */
            .sticky-column::after {
                content: '';
                position: absolute;
                top: 0;
                right: 0;
                height: 100%;
                width: 4px;
                background: linear-gradient(to right, rgba(0, 0, 0, 0.1), transparent);
            }

            .truncate-text {
                max-width: 200px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
        </style>

        <div class="overflow-x-auto">
            <table class="w-full text-sm border border-gray-300 min-w-max">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-2 border whitespace-nowrap sticky-header">#</th>
                        <th class="p-2 border whitespace-nowrap sticky-header" style="left: 40px;">Username</th>
                        <th class="p-2 border whitespace-nowrap">Neighbourhood</th>
                        <th class="p-2 border whitespace-nowrap">Phone</th>
                        <th class="p-2 border whitespace-nowrap">City</th>
                        <th class="p-2 border whitespace-nowrap">Message</th>
                        <th class="p-2 border whitespace-nowrap">Processed Status</th>
                        <th class="p-2 border whitespace-nowrap">View Query</th>
                        <th class="p-2 border whitespace-nowrap">Processed On</th>
                        <th class="p-2 border whitespace-nowrap">Processed remarks</th>

                    </tr>
                </thead>
                <tbody>
                    @forelse($datas as $index => $data)
                        <tr>
                            <td class="p-2 border text-center whitespace-nowrap sticky-column">{{ $index + 1 }}</td>
                            <td class="p-2 border whitespace-nowrap sticky-column" style="left: 40px;">
                                {{ $data->user->name ?? 'N/A' }}
                            </td>
                            <td class="p-2 border whitespace-nowrap">
                                {{ $data->user->neighborhood->name ?? 'N/A' }}
                            </td>
                            <td class="p-2 border whitespace-nowrap">{{ $data->phone_no ?? 'N/A' }}</td>
                            <td class="p-2 border whitespace-nowrap">
                                {{ $data->user->city->name ?? 'N/A' }}
                            </td>
                            <td class="p-2 border">
                                <div class="truncate-text" title="{{ $data->message ?? 'N/A' }}">
                                    {{ $data->message ?? 'N/A' }}
                                </div>
                            </td>

                            <td class="p-2 border whitespace-nowrap">
                                @if ($data->status == 1)
                                    <span class="flex items-center justify-center text-theme-9">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                                            stroke-linecap="round" stroke-linejoin="round"
                                            class="feather feather-check-square w-4 h-4 mr-2">
                                            <polyline points="9 11 12 14 22 4"></polyline>
                                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                                        </svg> Processed
                                    </span>
                                @else
                                    <span class="flex items-center justify-center text-theme-6">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                                            stroke-linecap="round" stroke-linejoin="round"
                                            class="feather feather-x-circle w-4 h-4 mr-2">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="15" y1="9" x2="9" y2="15"></line>
                                            <line x1="9" y1="9" x2="15" y2="15"></line>
                                        </svg> Unprocessed
                                    </span>
                                @endif
                            </td>
                            <td class="p-2 border text-center whitespace-nowrap">
                                <a href="{{ route('admin.view', $data->id) }}" class="btn btn-primary">View</a>
                            </td>

                            <td class="p-2 border text-center whitespace-nowrap">
                                {{ $data->processed_on ? $data->processed_on->format('d-m-y') : 'N/A' }}
                            </td>
                            <td class="p-2 border">
                                <div class="truncate-text" title="{{ $data->remarks ?? 'N/A' }}">
                                    {{ $data->remarks ?? 'N/A' }}
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="p-4 border text-center text-gray-500">No Contact Us Queries found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $datas->links() }}
    </div>
@endsection

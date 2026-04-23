@extends('admin.layout.app')

@section('content')
<style>
    /* Sticky top header */
    thead th {
        position: sticky;
        top: 0;
        z-index: 30;
        background: #f3f4f6;
    }

    /* Sticky first column (#) */
    .sticky-col-1 {
        position: sticky;
        left: 0;
        z-index: 40;
        background: #f3f4f6;
    }

    /* Sticky second column (Member) */
    .sticky-col-2 {
        position: sticky;
        left: 50px;
        /* adjust based on first column width */
        z-index: 35;
        background: #f3f4f6;
    }

    /* Sticky third column (Created) */
    .sticky-col-3 {
        position: sticky;
        left: 200px;
        /* adjust based on previous column widths */
        z-index: 34;
        background: #f3f4f6;
    }
</style>

<div class="intro-y box mt-3 w-full">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">WhatsApp Message Status</h2>
    </div>

    <div class="p-4">
        <!-- Filter -->
        <form method="GET" action="{{ url()->current() }}" class="flex space-x-4 mb-4 items-center">
            <label for="status" class="text-gray-700">Filter by Status:</label>
            <select name="status" id="status" onchange="handleFilterChange(this)" class="form-select w-40">
                <option value="">All</option>
                <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}>Sent</option>
                <option value="delivered" {{ request('status') == 'delivered' ? 'selected' : '' }}>Delivered</option>
                <option value="read" {{ request('status') == 'read' ? 'selected' : '' }}>Read</option>
                <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
            </select>

            <select style="margin-left : 20px !important" name="verified" id="verified" onchange="handleFilterChange(this)" class="form-select w-40">
                <option value="">All</option>
                <option value="1" {{ request('verified') === '1' ? 'selected' : '' }}>Verified</option>
                <option value="0" {{ request('verified') === '0' ? 'selected' : '' }}>Non Verified</option>
            </select>

            <script>
                function handleFilterChange(select) {
                    if (select.value === '') {
                        window.location.href = "{{ url()->current() }}";
                    } else {
                        select.form.submit();
                    }
                }
            </script>

        </form>


        <!-- Main Table -->
        <div class="overflow-x-auto">
            <table class="table w-full border">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="border px-2 py-1 text-center sticky-col-1">#</th>
                        <th class="border px-2 py-1 text-center sticky-col-2">Member</th>
                        <th class="border px-2 py-1 text-center ">Created</th>
                        <th class="border px-2 py-1 text-center">Neighbourhood Name</th>
                        <th class="border px-2 py-1 text-center">User City</th>
                        <th class="border px-2 py-1 text-center">Member Status</th>
                        <th class="border px-2 py-1 text-center">Phone</th>
                        <th class="border px-2 py-1 text-center">Second Step</th>
                        <th class="border px-2 py-1 text-center">Third Step</th>
                        <th class="border px-2 py-1 text-center">Status</th>
                        <th class="border px-2 py-1 text-center">Messages</th>
                        <th class="border px-2 py-1 text-center">Latest Status</th>
                        <th class="border px-2 py-1 text-center">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($fidata as $index => $user)
                    <tr>
                        <td class="border text-center sticky-col-1">{{ $index + 1 }}</td>
                        <td class="border text-center sticky-col-2">{{ $user->name ?? 'Unknown' }}</td>
                        <td class="border text-center">
                            {{ $user->created_at ? \Carbon\Carbon::parse($user->created_at)->format('d/m/Y H:i:s') : '-' }}
                        </td>
                        <td class="border text-center">{{ $user->neighbourhood ?? 'N/A' }}</td>
                        <td class="border text-center">{{ $user->user?->City?->name ?? 'N/A' }}</td>
                        <td class="border text-center">
                            {{ ($user->verified ?? 0) == 0 ? 'Registration Message' : 'Festive Message' }}
                        </td>
                        <td class="border text-center">{{ $user->phone ?? '-' }}</td>

                        <td class="border text-center">
                            @if($user->user?->second_step == 1)
                            <span class="text-success fw-bold">Completed</span>
                            @else
                            <span class="text-danger fw-bold">Not Completed</span>
                            @endif
                        </td>

                        <td class="border text-center">
                            @if($user->user?->third_step == 1)
                            <span class="text-success fw-bold">Completed</span>
                            @else
                            <span class="text-danger fw-bold">Not Completed</span>
                            @endif
                        </td>

                        <td class="border text-center">
                            @if($user->user?->verified == 1)
                            <span class="text-success fw-bold">Verified</span>
                            @else
                            <span class="text-danger fw-bold">Not Verified Till Now</span>
                            @endif
                        </td>

                        <td class="border text-center">{{ $user->productions?->count() ?? 0 }}</td>

                        <td class="border text-center">
                            {{ ucfirst($user->productions?->first()?->latestStatus?->status ?? '-') }}
                        </td>

                        <td class="border text-center">
                            <button type="button"
                                onclick="document.getElementById('details-{{ $user->id }}').classList.toggle('hidden')"
                                class="btn btn-primary">
                                View Status
                            </button>
                        </td>
                    </tr>

                    <!-- Accordion Row -->
                    <tr id="details-{{ $user->id }}" class="hidden bg-gray-50">
                        <td colspan="7" class="p-2">
                            <table class="table w-full text-sm">
                                <thead class="bg-gray-200">
                                    <tr>
                                        <th class="border px-2 py-1 text-center">#</th>
                                        <th class="border px-2 py-1 text-center">Wamid</th>
                                        <th class="border px-2 py-1 text-center">Status</th>
                                        <th class="border px-2 py-1 text-center">Total Failed Count</th>
                                        <th class="border px-2 py-1 text-center">Created</th>
                                        <th class="border px-2 py-1 text-center">All Statuses</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                    $total = $user->productions?->count() ?? 0;
                                    $totalFailed = $user->productions?->unique('wamid')->sum('failed_count') ?? 0;
                                    @endphp

                                    @forelse($user->productions?->sortByDesc('created_at') ?? [] as $pIndex => $production)
                                    <tr>
                                        <td class="border text-center">{{ $total - $pIndex }}</td>
                                        <td class="border text-center">{{ $production->wamid ?? '-' }}</td>
                                        <td class="border text-center">
                                            {{ ucfirst($production->latestStatus?->status ?? '-') }}
                                        </td>
                                        <td class="border text-center">{{ $production->failed_count ?? 0 }}</td>
                                        <td class="border text-center">
                                            {{ $production->created_at ? \Carbon\Carbon::parse($production->created_at)->format('d/m/Y H:i:s') : '-' }}
                                        </td>
                                        <td class="border">
                                            @if($production->statuses && $production->statuses->count())
                                            <ul>
                                                @foreach($production->statuses as $status)
                                                @if($status?->status && $status?->created_at)
                                                <li>
                                                    {{ $status->status }} -
                                                    {{ \Carbon\Carbon::parse($status->created_at)->format('d/m/Y H:i:s') }}
                                                </li>
                                                @endif
                                                @endforeach
                                            </ul>
                                            @else
                                            <span class="text-gray-400">No status history</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-gray-500 py-2">No messages for this user</td>
                                    </tr>
                                    @endforelse

                                    <tr>
                                        <td colspan="3" class="text-right font-bold">Total Failed Count:</td>
                                        <td class="border text-center font-bold">{{ $totalFailed }}</td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-gray-500 py-4">No users found.</td>
                    </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        <!-- Pagination -->
        <div class="mt-4">
            {{ $fidata->appends(request()->query())->links() }}

        </div>
    </div>
</div>
@endsection
@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5">
    <div class="p-4 bg-light border rounded shadow-sm mb-4">
        <h1 class="font-bold text-2xl text-gray-800 text-center">📊 Delhi User Report</h1>
    </div>

    <div class="p-4 bg-light border rounded shadow-sm mb-4">

        <h1 class="font-bold text-2xl text-gray-800 text-center mb-3">Filters</h1>

        <!-- Filters -->
        <form method="GET" action="{{ url()->current() }}" id="filterForm">
            <table class="table table-bordered align-middle">
                <tbody>
                    <tr>
                        <td>
                            <label class="text-sm text-gray-600 mb-1">Start Date</label>
                            <input type="date" name="start_date" value="{{ $filter['start'] ?? '' }}"
                                class="form-control form-control-sm" onchange="submitForm()">
                        </td>
                        <td>
                            <label class="text-sm text-gray-600 mb-1">End Date</label>
                            <input type="date" name="end_date" value="{{ $filter['end'] ?? '' }}"
                                class="form-control form-control-sm" onchange="submitForm()">
                        </td>
                        <td>
                            <label class="text-sm text-gray-600 mb-1">User Status</label>
                            <select name="user_filter" class="form-select form-select-sm" onchange="submitForm()">
                                <option value="all" {{ ($filter['user_filter'] ?? '') == 'all' ? 'selected' : '' }}>All</option>
                                <option value="verified" {{ ($filter['user_filter'] ?? '') == 'verified' ? 'selected' : '' }}>Verified</option>
                                <option value="awaited" {{ ($filter['user_filter'] ?? '') == 'awaited' ? 'selected' : '' }}>Awaited</option>
                                <option value="pending" {{ ($filter['user_filter'] ?? '') == 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="rejected" {{ ($filter['user_filter'] ?? '') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                                <option value="hold" {{ ($filter['user_filter'] ?? '') == 'hold' ? 'selected' : '' }}>Hold</option>
                                <option value="step2" {{ ($filter['user_filter'] ?? '') == 'step2' ? 'selected' : '' }}>Step 2 Completed</option>
                            </select>
                        </td>

                        <td>
                            <label class="text-sm text-gray-600 mb-1">Age</label>
                            <select name="age_filter" class="form-select form-select-sm" onchange="submitForm()">
                                <option value="all">All</option>
                                <option value="below_20" {{ ($filter['age_filter'] ?? '') == 'below_20' ? 'selected' : '' }}>Below 20</option>
                                <option value="20_30" {{ ($filter['age_filter'] ?? '') == '20_30' ? 'selected' : '' }}>20 - 30</option>
                                <option value="30_40" {{ ($filter['age_filter'] ?? '') == '30_40' ? 'selected' : '' }}>30 - 40</option>
                                <option value="40_50" {{ ($filter['age_filter'] ?? '') == '40_50' ? 'selected' : '' }}>40 - 50</option>
                                <option value="50_60" {{ ($filter['age_filter'] ?? '') == '50_60' ? 'selected' : '' }}>50 - 60</option>
                                <option value="60_70" {{ ($filter['age_filter'] ?? '') == '60_70' ? 'selected' : '' }}>60 - 70</option>
                                <option value="70_80" {{ ($filter['age_filter'] ?? '') == '70_80' ? 'selected' : '' }}>70 - 80</option>
                                <option value="80_90" {{ ($filter['age_filter'] ?? '') == '80_90' ? 'selected' : '' }}>80 - 90</option>
                            </select>
                        </td>
                    </tr>

                    <tr>

                        <td>
                            <label class="text-sm text-gray-600 mb-1">Gender</label>
                            <select name="genderFilter" class="form-select form-select-sm" onchange="submitForm()">
                                <option value="all">All</option>
                                <option value="male" {{ ($filter['genderFilter'] ?? '') == 'male' ? 'selected' : '' }}>Male</option>
                                <option value="female" {{ ($filter['genderFilter'] ?? '') == 'female' ? 'selected' : '' }}>Female</option>
                                <option value="trans" {{ ($filter['genderFilter'] ?? '') == 'trans' ? 'selected' : '' }}>Trans</option>
                            </select>
                        </td>
                        <td>
                            <label class="text-sm text-gray-600 mb-1">Device</label>
                            <select name="deviceFilter" class="form-select form-select-sm" onchange="submitForm()">
                                <option value="all">All</option>
                                <option value="android" {{ ($filter['deviceFilter'] ?? '') == 'android' ? 'selected' : '' }}>Android</option>
                                <option value="ios" {{ ($filter['deviceFilter'] ?? '') == 'ios' ? 'selected' : '' }}>iOS</option>
                            </select>
                        </td>

                        <!-- <td>
                            <label class="text-sm text-gray-600 mb-1">Time Slot</label>
                            <select name="reg_time_range" class="form-select form-select-sm " onchange="submitForm()">
                                <option value="all">All</option>
                                @for ($i = 0; $i < 24; $i++)
                                    @php
                                    $start=str_pad($i, 2, '0' , STR_PAD_LEFT);
                                    $end=str_pad($i + 1, 2, '0' , STR_PAD_LEFT);
                                    $key="time_range_{$start}_{$end}" ;
                                    @endphp
                                    <option value="{{ $key }}" {{ ($filter['reg_time_range'] ?? '') == $key ? 'selected' : '' }}>
                                    {{ $start }}:00 - {{ $end }}:00
                                    </option>
                                    @endfor
                            </select>
                        </td> -->
                    </tr>
                </tbody>
            </table>
        </form>

        <script>
            function submitForm() {
                document.getElementById('filterForm').submit();
            }
        </script>

        <div class="mt-4 text-center">
            <a href="/admin/ProductionUserDataall" class="btn btn-danger fw-bold">Clear Filters</a>
        </div>
    </div>



    <div class="p-5">
        <table class="w-full border-collapse border border-gray-300 text-sm">
            <tbody>
                <!-- User Stats Group -->
                <tr class="bg-gray-200">
                    <td colspan="2" class="border p-2 font-bold text-center">📊 User Statistics</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Delhi Users (Except Bhubaneswar)</td>
                    <td class="border p-2">{{ $filtered_users->total() }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">2nd Step Completed</td>
                    <td class="border p-2">{{ $step2_completed }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Verified Users</td>
                    <td class="border p-2">{{ $verified_users }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Awaited Users</td>
                    <td class="border p-2">{{ $awaited_users }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Pending (2nd Step Completed Pending)</td>
                    <td class="border p-2">{{ $pending_2nd_done }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Rejected</td>
                    <td class="border p-2">
                        
                        {{ $rejected }}
                    </td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Hold (Also in Awaited Users)</td>
                    <td class="border p-2">
                        {{ $hold }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">2nd Step Not Completed</td>
                    <td class="border p-2">
                        {{ $filtered_users->total() - $step2_completed }}
                    </td>

                <!-- Gender Breakdown Group -->
                <tr class="bg-gray-200">
                    <td colspan="2" class="border p-2 font-bold text-center">👥 Gender Breakdown</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Male</td>
                    <td class="border p-2">{{ $gender_breakdown['male'] }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Female</td>
                    <td class="border p-2">{{ $gender_breakdown['female'] }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Unknown</td>
                    <td class="border p-2">{{ $gender_breakdown['unknown'] }}</td>
                </tr> 

                <!-- Device Type Group -->
                <tr class="bg-gray-200">
                    <td colspan="2" class="border p-2 font-bold text-center">📱 Device Type</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Android</td>
                    <td class="border p-2">{{ $device_count['android'] }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">iOS</td>
                    <td class="border p-2">{{ $device_count['ios'] }}</td>
                </tr>
            </tbody>
        </table>

        <div class="overflow-x-auto overflow-y-auto mt-6" style="max-height: 500px;">
            <table class="w-full border border-gray-300 text-sm">
                <thead>
                    <tr>
                        <th colspan="6" class="border p-2 sticky top-0 bg-white text-center bg-gray-200">
                            <h2 class="text-lg font-semibold">Time Wise Data (6 Hr Slots)</h2>
                        </th>
                    </tr>
                    <tr class="bg-gray-100">
                        <th class="border p-2 sticky top-0 bg-white text-center">Time Slot</th>
                        <th class="border p-2 sticky top-0 bg-white text-center">Total Users</th>
                        <th class="border p-2 sticky top-0 bg-white text-center">Step 2 Completed</th>
                        <th class="border p-2 sticky top-0 bg-white text-center">Verified Users</th>
                        <th class="border p-2 sticky top-0 bg-white text-center">Awaited Users</th>
                    </tr>
                </thead>

                <tbody>
                    @php
                    // 6 hr slots define
                    $slots = [
                    ['start' => 0, 'end' => 6], // 12 AM - 6 AM
                    ['start' => 6, 'end' => 12], // 6 AM - 12 PM
                    ['start' => 12, 'end' => 18], // 12 PM - 6 PM
                    ['start' => 18, 'end' => 24], // 6 PM - 12 AM
                    ];
                    @endphp

                    @foreach($slots as $slot)
                    @php
                    $startLabel = \Carbon\Carbon::createFromTime($slot['start'])->format('g A');
                    $endLabel = \Carbon\Carbon::createFromTime($slot['end'] % 24)->format('g A');

                    // is slot ke sare ghante
                    $hours = range($slot['start'], $slot['end'] - 1);

                    // awaited users
                    $awaited = collect($data_awaited_slots)
                    ->whereIn('hour', $hours)
                    ->sum('count');

                    // verified users
                    $verified = collect($data_verified)
                    ->whereIn('hour', $hours)
                    ->sum('count');

                    // total users
                    $total = 0;
                    foreach ($hours as $hour) {
                    $slotKey = "time_range_" . str_pad($hour, 2, '0', STR_PAD_LEFT) . "_" . str_pad($hour+1, 2, '0', STR_PAD_LEFT);
                    $total += isset($time_range_data[$slotKey]) ? count($time_range_data[$slotKey]) : 0;
                    }

                    // step 2 users
                    $second = 0;
                    foreach ($hours as $hour) {
                    $slotKey = "time_range_" . str_pad($hour, 2, '0', STR_PAD_LEFT) . "_" . str_pad($hour+1, 2, '0', STR_PAD_LEFT);
                    $second += isset($second_step_time_range_data[$slotKey]) ? count($second_step_time_range_data[$slotKey]) : 0;
                    }

                    $rowClass = ($awaited || $total || $second) ? 'bg-green-50' : '';
                    @endphp

                    <tr class="{{ $rowClass }}">
                        <td class="border p-2 font-medium">{{ $startLabel }} - {{ $endLabel }}</td>
                        <td class="border p-2 text-center">{{ $total }}</td>
                        <td class="border p-2 text-center">{{ $second }}</td>
                        <td class="border p-2 text-center">{{ $verified }}</td>
                        <td class="border p-2 text-center">{{ $awaited }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>




        <table class="w-full border border-gray-300 text-sm mt-6">
            <thead class="bg-gray-100 font-semibold">
                <tr>
                    <th class="border p-2">Age Range</th>
                    <th class="border p-2">User Count</th>
                </tr>
            </thead>
            <tbody>
                @foreach($age_count as $range => $count)
                <tr>
                    <td class="border p-2">{{ $range }}</td>
                    <td class="border p-2">{{ $count }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>



        <!-- <div class="overflow-x-auto overflow-y-auto mt-6" style="max-height: 500px;">
            <table class="w-full border border-gray-300 text-sm">
                <thead>
                    <tr>
                        <th class="border p-2 sticky-header">Time Slot (User Registration)</th>
                        <th class="border p-2 sticky-header">Awaited Users</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($data_awaited_slots as $slot)
                    @php
                    $start = \Carbon\Carbon::createFromTime($slot['hour'])->format('g A');
                    $end = \Carbon\Carbon::createFromTime(($slot['hour']+1)%24)->format('g A');
                    @endphp
                    <tr>
                        <td class="border p-2">{{ $start }} - {{ $end }}</td>
                        <td class="border p-2">{{ $slot['count'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="overflow-x-auto overflow-y-auto mt-6" style="max-height: 500px;">
            <table class="w-full border border-gray-300 text-sm">
                <thead>
                    <tr>
                        <th class="border p-2 sticky-header">Time Slot (User Registration)</th>
                        <th class="border p-2 sticky-header">Total User Count</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($time_range_data as $slot => $users)

                    <tr>
                        <td class="border p-2">
                            @php
                            $slotParts = explode('_', $slot);
                            echo $slotParts[2] . ':00 - ' . $slotParts[3] . ':00';
                            @endphp
                        </td>
                        <td class="border p-2">{{ count($users) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>




        <div class="overflow-x-auto overflow-y-auto mt-6" style="max-height: 500px;">
            <table class="w-full border border-gray-300 text-sm">
                <thead>
                    <tr>
                        <th class="border p-2 sticky-header">Time Slot For Second Step (Approx)</th>
                        <th class="border p-2 sticky-header">User Count</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($second_step_time_range_data as $slot => $users)
                    <tr>
                        <td class="border p-2">
                            @php
                            $slotParts = explode('_', $slot);
                            echo $slotParts[2] . ':00 - ' . $slotParts[3] . ':00';
                            @endphp
                        </td>
                        <td class="border p-2">{{ count($users) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div> -->







        <table class="w-full border border-gray-300 text-sm mt-6">
            <thead class="bg-gray-50">
                <tr>
                    <th class="border p-2">Document Type</th>
                    <th class="border p-2">Uploaded Count</th>
                </tr>
            </thead>
            <tbody>
                @foreach($doc_stats as $doc => $count)
                <tr>
                    <td class="border p-2">{{ ucwords(str_replace('_', ' ', $doc)) }}</td>
                    <td class="border p-2">{{ $count }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <style>
            .sticky-column {
                position: -webkit-sticky;
                position: sticky;
                left: 0;
                background: white;
                z-index: 10;
            }

            .sticky-header {
                position: -webkit-sticky;
                position: sticky;
                top: 0;
                background: linear-gradient(to bottom, #f3f4f6, #e5e7eb);
                /* soft grey gradient */
                color: #374151;
                /* dark grey text */
                font-weight: 600;
                z-index: 20;
            }

            /* Optional: row hover effect */
            tbody tr:hover {
                background-color: #f9fafb;
                /* halka grey row hover */
            }
        </style>

        <div class="overflow-x-auto overflow-y-auto mt-6" style="max-height: 500px;">
            <table class="w-full border border-gray-300 text-sm">
                <thead>
                    <tr>
                        <th class="border p-2 sticky-header sticky-column">#</th>
                        <th class="border p-2 sticky-header">Name</th>
                        <th class="border p-2 sticky-header">Verified</th>
                        <th class="border p-2 sticky-header">Awaited</th>
                        <th class="border p-2 sticky-header">Gender</th>
                        <th class="border p-2 sticky-header">City</th>
                        <th class="border p-2 sticky-header">Step 2 Complete</th>
                        <th class="border p-2 sticky-header">Second Step Difference</th>
                        <th class="border p-2 sticky-header">Device</th>
                        <th class="border p-2 sticky-header">Created At</th>
                    </tr>
                </thead>

                {{-- @php
                $sorted_users = collect($filtered_users)->sortByDesc(function($user) {
                return strtotime($user['created_at']);
                })->values();
                @endphp --}}

                <tbody>
                   @foreach($filtered_users as $index => $user)
                    <tr>
                        <td class="border p-2 sticky-column">{{ ($filtered_users->currentPage() - 1) * $filtered_users->perPage() + $loop->iteration }}</td>
                        <td class="border p-2">{{ $user['user_name'] }}</td>
                        <td class="border p-2">{{ $user['verified'] ? 'Yes' : 'No' }}</td>
                        <td class="border p-2">{{ $user['await_status'] ? 'Yes' : 'No' }}</td>
                        <td class="border p-2">
                            {{ $user['gender'] == 'male' ? 'Male' : ($user['gender'] == 'female' ? 'Female' : ($user['gender'] == 'other' ? 'Trans' : 'Unknown')) }}
                            {{-- @php
                            $g = $user['gender'];
                            echo $g == 'male' ? 'Male' : ($g == 'female' ? 'Female' : ($g == 'other' ? 'Trans' : 'Unknown'));
                            @endphp --}}
                        </td>
                        <td class="border p-2">{{ $user['city_id'] }}</td>
                        <td class="border p-2">{{ $user['step_2_complete'] == 1 ? 'Yes' : 'No' }}</td>
                        <td class="border p-2">{{ $user['secodn_step_diff'] }}</td>
                        <td class="border p-2">
                            {{ ucfirst($user['device'] ?? 'N/A') }}
                        </td>
                        <td class="border p-2">{{ \Carbon\Carbon::parse($user['created_at'])->format('d-m-Y') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{-- @php
            echo "happy" . $filtered_users;
            @endphp --}}
    {{ $filtered_users->links() }}
</div>
    </div>
</div>
@endsection
@extends('admin.layout.app')

@section('content')
<div class="intro-y box px-5 pt-5 mt-5">
    {{-- User Info --}}
    <div class="flex flex-col lg:flex-row border-b border-gray-200 dark:border-dark-5 pb-5 -mx-5">
        <div class="flex flex-1 px-5 items-center justify-center lg:justify-start">
            <div class="w-20 h-20 sm:w-24 sm:h-24 flex-none lg:w-32 lg:h-32 image-fit relative">
                <img alt="User Pic" class="rounded-full" src="{{ asset('/storage/' . $user->userpic) }}">
            </div>
            <div class="ml-5">
                <div class="w-24 sm:w-40 truncate font-medium text-lg">
                    {{ $user->name ?: $user->first_name . " " .  $user->last_name }}
                </div>
                <div class="text-gray-600">{{ $user->id }} | {{ $user->neighborhood->name ?? 'N/A'}}</div>
            </div>
        </div>
        <div class="mt-6 lg:mt-0 flex-1 dark:text-gray-300 px-5 border-l border-r border-gray-200 dark:border-dark-5 pt-5">
            <div class="font-medium text-center lg:text-left lg:mt-3">Contact Details</div>
            <div class="flex flex-col mt-4">
                <div class="flex items-center"><i data-feather="mail" class="w-4 h-4 mr-2"></i>{{ $user->email }}</div>
                <div class="flex items-center mt-3"><i data-feather="phone" class="w-4 h-4 mr-2"></i>{{ $user->phone_no }}</div>
                <div class="flex items-center mt-3"><i data-feather="user" class="w-4 h-4 mr-2"></i>{{ $user->gender ?? 'N/A'}}</div>
            </div>
        </div>
        <div class="mt-6 lg:mt-0 flex-1 flex items-center justify-center px-5 border-t lg:border-0 border-gray-200 dark:border-dark-5 pt-5">
            <div class="flex flex-col mt-4">
                <div class="flex items-center"><i data-feather="globe" class="w-4 h-4 mr-2"></i>{{ $user->city->name ?? 'N/A' }}</div>
                <div class="flex items-center mt-3"><i data-feather="home" class="w-4 h-4 mr-2"></i>{{ $user->address_line_one ?: $user->address_line_one . ' ' . $user->address_line_two }}</div>
                <div class="flex items-center mt-3"><i data-feather="map-pin" class="w-4 h-4 mr-2"></i>{{ $user->pincode ?? 'N/A'}}</div>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="nav nav-tabs flex-col sm:flex-row justify-center lg:justify-start" role="tablist">
        <a id="profile-tab" data-toggle="tab" data-target="#profile" href="javascript:;"
            class="py-4 sm:mr-8 flex items-center active" role="tab">
            <i class="w-4 h-4 mr-2" data-feather="user"></i> Profile
        </a>
    </div>

    <div class="tab-content mt-5">
        <div id="profile" class="tab-pane active">
            <div class="grid grid-cols-12 gap-6">
                <div class="intro-y box col-span-12 lg:col-span-6">
                    <div class="flex items-center px-5 py-5 border-b">
                        <h2 class="font-medium text-base mr-auto">Latest Activity</h2>
                    </div>
                    <div class="p-5">
                        <div class="preview">
                            <div class="overflow-x-auto">
                                <table class="table">
                                    <thead>
                                        <tr class="bg-gray-200">
                                            <th class="border-b-2 text-center">Module</th>
                                            <th class="border-b-2 text-center">Title</th>
                                            <th class="border-b-2 text-center">Neighbourhood</th>
                                            <th class="border-b-2 text-center">Created On</th>
                                            <th class="border-b-2 text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($latestData as $row)
                                        <tr>
                                            <td class="border text-center">{{ $row['module'] ?? '' }}</td>
                                            <td class="border text-center">{{ $row['title'] ?? '' }}</td>
                                            <td class="border text-center">{{ $row['neighbourhood'] ?? '' }}</td>
                                            <td class="border text-center">{{ optional($row['created'])->format('d M Y') }}</td>
                                            <td class="border text-center">
                                                <a href="{{ $row['action'] ?? '#' }}" class="text-blue-500">View</a>
                                            </td>
                                        </tr>
                                        @endforeach

                                    </tbody>

                                </table>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="intro-y box col-span-12 lg:col-span-6">
                    <div class="flex items-center px-5 py-5 border-b">
                        <h2 class="font-medium text-base mr-auto">Total Activity</h2>
                    </div>
                    <div class="p-5">

                        <div class="preview">
                            <div class="overflow-x-auto">
                                <table class="table">
                                    <thead class="sticky-header">
                                        <tr class="bg-gray-200">
                                            <th
                                                class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">
                                                Module
                                            </th>
                                            <th
                                                class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">
                                                Created
                                            </th>
                                            <th
                                                class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">
                                                Joined
                                            </th>
                                            <th
                                                class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">
                                                Comments
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="bg-white border-b">
                                            <td class="border text-center">
                                                Posts
                                            </td>
                                            <td class="border text-center">
                                                <a
                                                    href="javascript:;"
                                                    data-toggle="modal"
                                                    data-target="#universalModal"
                                                    onclick='openUniversalModal("Posts", ["#","Title", "neighbourhood" , "Created On","Action"], @json($universalData["posts"]))'>
                                                    <div class="pl-4" style="padding-left: 20%">
                                                        <div
                                                            class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                            {{ $user->posts->count() }}
                                                        </div>
                                                    </div>
                                                </a>
                                            </td>
                                            <td class="border text-center">N/A</td>
                                            {{-- Comments --}}
                                            <td class="border text-center">
                                                <a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Post Comments", ["#","Comment","neighbourhood","Created On","Action"], @json($universalData["post_comments"]))'>
                                                    <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                        {{ $postcomment }}
                                                    </div>
                                                </a>
                                            </td>
                                        </tr>
                                        <tr class="bg-white border-b">
                                            <td class="border text-center">
                                                Groups
                                            </td>
                                            <td class="border text-center"> <a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Groups", ["#","Title", "neighbourhood" , "Created On","Action"], @json($universalData["groups"]))'>
                                                    <div class="pl-4" style="padding-left: 20%;">
                                                        <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                            {{ $user->groups->count() }}
                                                        </div>
                                                    </div>
                                                </a></td>
                                            <td class="border text-center">
                                                <a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Joined Groups", ["#","Title", "neighbourhood" , "Joined On","Action"], @json($universalData["group_joins"]))'>
                                                    <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                        {{ $groupjoined }}
                                                    </div>
                                                </a>
                                            </td>
                                            <td class="border text-center"> N/A</td>
                                        </tr>
                                        <tr class="bg-white border-b">
                                            <td class="border text-center">
                                                Polls
                                            </td>
                                            <td class="border text-center"><a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Polls", ["#","Question", "neighbourhood", "Created On","Action"], @json($universalData["polls"]))'>
                                                    <div class="pl-4" style="padding-left: 20%;">
                                                        <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                            {{ $user->polls->count() }}
                                                        </div>
                                                    </div>
                                                </a></td>
                                            <td class="border text-center">
                                                <a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Voted Polls", ["#","Question", "neighbourhood", "Voted On","Action"], @json($universalData["poll_votes"]))'>
                                                    <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                        voted : {{ $polevoted }}
                                                    </div>
                                                </a>
                                            </td>
                                            <td class="border text-center">N/A</td>
                                        </tr>
                                        <tr class="bg-white border-b">
                                            <td class="border text-center">
                                                Events
                                            </td>
                                            <td class="border text-center"><a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Events", ["#","Title","neighbourhood" , "Created On","Action"], @json($universalData["events"]))'>
                                                    <div class="pl-4" style="padding-left: 20%;">
                                                        <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                            {{ $user->events->count() }}
                                                        </div>
                                                    </div>
                                                </a></td>
                                            {{-- Joined --}}
                                            <td class="border text-center">
                                                <a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Joined Events", ["#","Title","neighbourhood","Joined On","Action"], @json($universalData["event_joins"]))'>
                                                    <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                        {{ $eventjoined }}
                                                    </div>
                                                </a>
                                            </td>

                                            {{-- Comments --}}
                                            <td class="border text-center">
                                                <a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Event Comments", ["#","Comment","neighbourhood","Created On","Action"], @json($universalData["event_comments"]))'>
                                                    <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                        {{ $eventcomment }}
                                                    </div>
                                                </a>
                                            </td>
                                        </tr>
                                        <tr class="bg-white border-b">
                                            <td class="border text-center">
                                                Businesses
                                            </td>
                                            <td class="border text-center"><a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Businesses", ["#","Title", "neighbourhood" , "Created On","Action"], @json($universalData["businesses"]))'>
                                                    <div class="pl-4" style="padding-left: 20%;">
                                                        <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                            {{ $user->businesses->count() }}
                                                        </div>
                                                    </div>
                                                </a></td>
                                            {{-- Ratings --}}
                                            <td class="border text-center">
                                                <a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Business Ratings", ["#","Rating","neighbourhood","Created On","Action"], @json($universalData["business_ratings"]))'>
                                                    <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                        {{ $businessrating }}
                                                    </div>
                                                </a>
                                            </td>

                                            {{-- Reviews --}}
                                            <td class="border text-center">
                                                <a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Business Reviews", ["#","Review","neighbourhood","Created On","Action"], @json($universalData["business_reviews"]))'>
                                                    <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                        {{ $businessreview }}
                                                    </div>
                                                </a>
                                            </td>
                                        </tr>
                                        <tr class="bg-white border-b">
                                            <td class="border text-center">
                                                Market Products
                                            </td>
                                            <td class="border text-center"><a href="javascript:;" data-toggle="modal" data-target="#universalModal"
                                                    onclick='openUniversalModal("Market Products", ["#","Title", "neighbourhood" , "Created On","Action"], @json($universalData["markets"]))'>
                                                    <div class="pl-4" style="padding-left: 20%;">
                                                        <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                                            {{ $user->markets->count() }}
                                                        </div>
                                                    </div>
                                                </a></td>
                                            <td class="border text-center"> N/A </td>
                                            <td class="border text-center"> N/A </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


{{-- UNIVERSAL MODAL --}}
<div id="universalModal" class="modal modal-slide-over" data-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog" style="width : 40% !important;">
        <div class="modal-content">
            <a data-dismiss="modal" href="javascript:;">
                <i data-feather="x" class="w-8 h-8 text-gray-500"></i>
            </a>
            <div class="modal-header">
                <h2 id="modalTitle" class="font-medium text-base mr-auto"></h2>
            </div>
            <div class="modal-body">
                <div class="p-5">
                    <div class="preview">
                        <div class="overflow-x-auto">
                            <table class="table">
                                <thead id="modalHead"></thead>
                                <tbody id="modalBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button data-dismiss="modal" class="btn btn-outline-secondary w-20 mr-1">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- JS Function --}}
@push('scripts')
<script>
    function openUniversalModal(title, columns, rows) {
        document.getElementById("modalTitle").innerText = title;

        // Table head
        let head = "<tr>";
        columns.forEach(col => head += `<th>${col}</th>`);
        head += "</tr>";
        document.getElementById("modalHead").innerHTML = head;

        // Table body
        let body = "";
        rows.forEach((row, i) => {
            body += `<tr>
            <td>${i+1}</td>
            <td>${row.title}</td>
            <td>${row.neighbourhood}</td>
            <td>${row.created}</td>
            <td><a href="${row.action}" class="text-theme-1">View</a></td>
        </tr>`;
        });
        document.getElementById("modalBody").innerHTML = body;
    }
</script>
@endpush
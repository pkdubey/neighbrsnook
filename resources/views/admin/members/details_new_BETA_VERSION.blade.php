{{-- member_details.blade.php --}}
@extends('admin.layout.app')

@section('content')
<!-- Magnific Popup CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/magnific-popup.min.css">

<style>
    /* Sticky header & first column */
    .sticky-header {
        position: sticky;
        top: 0;
        background: #f3f4f6;
        z-index: 20;
    }

    .sticky-column {
        position: sticky;
        left: 0;
        background: #f8fafc;
        z-index: 25;
    }

    /* Table grid look */
    .table-grid {
        border-collapse: collapse;
        width: 100%;
    }

    .table-grid th,
    .table-grid td {
        border: 1px solid #d1d5db;
        padding: 8px;
        font-size: 0.95rem;
        vertical-align: middle;
        white-space: nowrap;
    }

    /* Small helpers */
    .doc-img {
        max-height: 120px;
        object-fit: cover;
        display: block;
    }

    .btn {
        padding: 6px 10px;
        border-radius: 4px;
        cursor: pointer;
    }

    .btn-danger {
        background: #ef4444;
        color: #fff;
        border: none;
    }

    .btn-success {
        background: #10b981;
        color: #fff;
        border: none;
    }

    .btn-info {
        background: #3b82f6;
        color: #fff;
        border: none;
    }

    .btn[disabled],
    .disabled-btn {
        background: gray !important;
        border-color: gray !important;
        cursor: not-allowed;
    }

    .edit-form {
        gap: 8px;
        align-items: center;
    }

    .hidden {
        display: none !important;
    }

    /* responsive scroll container */
    .overflow-x {
        overflow-x: auto;
    }
</style>

<!-- jQuery + Magnific -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/jquery.magnific-popup.min.js"></script>

<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Member Details</h2>

        {{-- Delete form (controller to enforce god-user protection) --}}
        <form method="POST" action="{{ route('admin.DeleteMembers') }}" class="ml-auto">
            @csrf
            <input type="hidden" name="user_id" value="{{ $user->id }}">
            <button type="submit"
                class="btn btn-danger action-btn">
                Delete User
            </button>
        </form>
    </div>


    <div class="p-5 space-y-6">

        <!-- Top summary table (grid) -->
        <div class="overflow-x">
            <table class="table-grid mb-4">
                <thead>
                    <tr class="sticky-header">
                        <th class="sticky-column">ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>User Pic</th>
                        <th>Emergency_No</th>
                        <th>Gender</th>
                        <th>DOB</th>
                        <th>Status</th>
                        <th>Joined On</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="sticky-column">{{ $user->id }}</td>
                        <td>
                            <span class="view-mode">{{ $user->name }}</span><br> <!-- line break -->

                            <button type="button" class="edit-btn btn btn-info" style="margin-top:4px;">Edit</button>

                            <!-- inline edit form (hidden) -->
                            <form action="{{ route('admin.memberedit') }}" method="POST" class="edit-form hidden" style="display:inline-flex;">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $user->id }}">
                                <input type="text" name="name" value="{{ $user->name }}" style="padding:6px; border:1px solid #ddd; border-radius:4px;">
                                <button type="submit" class="btn btn-success action-btn">Save</button>
                            </form>
                        </td>

                        <td>
                            <span class="view-mode">{{ $user->email }}</span><br>
                            <button type="button" class="edit-btn btn btn-info" style="margin-top:4px;">Edit</button>
                            <form action="{{ route('admin.memberedit') }}" method="POST" class="edit-form hidden" style="display:inline-flex;">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $user->id }}">
                                <input type="email" name="email" value="{{ $user->email }}" style="padding:6px; border:1px solid #ddd; border-radius:4px;">
                                <button type="submit" class="btn btn-success action-btn">Save</button>
                            </form>
                        </td>
                        <td>
                            <span class="view-mode">{{ $user->phone_no }}</span><br>
                            <form action="{{ route('admin.memberedit') }}" method="POST" class="edit-form hidden" style="display:inline-flex;">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $user->id }}">
                                <input type="text" name="phone_no" value="{{ $user->phone_no }}" style="padding:6px; border:1px solid #ddd; border-radius:4px;">
                                <button type="submit" class="btn btn-success action-btn">Save</button>
                            </form>
                            <button type="button" class="edit-btn btn btn-info" style="margin-top:4px;">Edit</button>
                        </td>
                        <!-- <td>
							<span class="view-mode">
								<img src="{{ Storage::url($user->userpic) }}" 
									 alt="User Profile Picture"
									 class="border border-gray-300 rounded-full w-50 h-50 object-cover">
							</span>
						</td> -->

                        <td>
                            <span class="view-mode">
                                @php
                                $imgPath = $user->userpic;
                                $fullPath = $imgPath ? 'public/' . $imgPath : null;
                                @endphp

                                @if($imgPath )
                                <img src="{{ asset('storage/' . $imgPath) }}"
                                    alt="User Profile Picture"
                                    class="border border-gray-300 rounded-full w-50 h-50 object-cover" style="width: 80px; height: 80px;">
                                @else
                                <span class="text-gray-500 font-semibold">No Pic</span>
                                @endif
                            </span>
                        </td>


                        <td>{{ $user->emer_phone ?? 'N/A' }}</td>
                        <td>{{ $user->gender ? ucfirst($user->gender) : 'N/A' }}</td>
                        <td>
                            <span class="view-mode">{{ $user->dob ? \Carbon\Carbon::parse($user->dob)->format('d-m-Y') : 'N/A' }}</span><br>
                            <button type="button" class="edit-btn btn btn-info" style="margin-top:4px;">Edit</button>

                            <!-- inline edit form (hidden) -->
                            <form action="{{ route('admin.memberedit') }}" method="POST" class="edit-form hidden" style="display:inline-flex;">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $user->id }}">
                                <input type="date" name="dob" value="{{ $user->dob ? $user->dob->format('Y-m-d') : '' }}" style="padding:6px; border:1px solid #ddd; border-radius:4px;">
                                <button type="submit" class="btn btn-success action-btn">Save</button>
                            </form>
                        </td>

                        <td>{!! $user->status == 1 ? '<span style="color:green;font-weight:700">Active</span>' : '<span style="color:red;font-weight:700">Inactive</span>' !!}</td>
                        <td>{{ $user->created_at ? $user->created_at->format('d-m-Y H:i:s') : 'N/A' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>


        @if($user->verified == 0)
        <!-- Address + Account two-column -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="border p-4 rounded">
                <h3 class="font-bold text-lg mb-3">Neighborhood Information</h3>
                <div class="overflow-x">

                    <!-- Form start (outside table) -->
                    <form action="{{ route('admin.neighbouhood_ajax.store') }}" method="POST" style="display:block;">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $user->id }}">

                        <table class="table-grid w-full" id="neighborhood-table">
                            <tbody>
                                <tr>
                                    <th class="text-left bg-gray-100">Neighborhood</th>
                                    <td>
                                        <select id="neighborhood-dropdown" name="neighborhood_id" class="border p-2 rounded w-full">
                                            <option value="{{ $user->Neighborhood->id ?? '' }}" selected>
                                                {{ $user->Neighborhood->name ?? 'Not Found' }}
                                            </option>

                                            @if(!empty($neighborhoods) && $neighborhoods->count())
                                            @foreach($neighborhoods as $n)
                                            @if($n->id != ($user->Neighborhood->id ?? 0))
                                            <option value="{{ $n->id }}">{{ $n->name }}</option>
                                            @endif
                                            @endforeach
                                            @endif
                                        </select>
                                    </td>
                                </tr>

                                <tr class="nearby-row">
                                    <th class="text-left bg-gray-100 align-top">Nearby Neighborhoods</th>
                                    <td id="nearby-neighborhoods-list">
                                        @if($user->nearbyNeighborhoods->count())
                                        <ul>
                                            @foreach($user->nearbyNeighborhoods as $nearby)
                                            @if($nearby->neighborhood)
                                            <li>{{ $nearby->neighborhood->name }}</li>
                                            @endif
                                            @endforeach
                                        </ul>
                                        @else
                                        <span class="text-gray-500 italic">No nearby neighborhoods of this user</span>
                                        @endif
                                    </td>
                                </tr>

                                <tr>
                                    <td colspan="2" class="pt-3">
                                        <div class="flex gap-3">
                                            <button type="submit" class="btn btn-info action-btn" style="margin-left:6px;">Save Neighborhood</button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </form>
                    <!-- Form end -->

                </div>
            </div>
        </div>
        @endif


        <!-- Modal -->
        <div id="imageModal" class="fixed inset-0 bg-black bg-opacity-70 hidden items-center justify-center z-50">
            <div class="relative bg-white rounded-lg shadow-lg max-w-3xl w-full p-4">
                <!-- Close Button -->
                <button onclick="closeImageModal()"
                    class="absolute top-2 right-2 text-white hover:text-red-500 text-2xl font-bold">
                    ✕
                </button>

                <!-- Image -->
                <img id="modalImage" src="" alt="Document Image" style="height: 450px; width: 650px;" class="max-h-[50vh] mx-auto rounded">
            </div>
        </div>


        <div class="border p-4 rounded">
            <h3 class="font-bold text-lg mb-3 bg-gray-200 cursor-pointer p-5" onclick="toggleSection('docs')">Documents ▼</h3>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-4" id="docs">
                @php
                $documents = [
                'Passport' => $user->passport,
                'Aadhar' => $user->aadhar,
                'Voter ID' => $user->voter_id,
                'Driving License' => $user->driving_license,
                'Rent Docs' => $user->rent_docs
                ];

                $validDocsExist = false;
                $invalidDocsExist = false;
                @endphp


                @foreach($documents as $label => $value)

                @php
                $decoded = is_string($value) ? json_decode($value, true) : (is_array($value) ? $value : []);
                $files = [];

                if(isset($decoded['front']) && isset($decoded['back'])) {
                $files = [$decoded['front'], $decoded['back']];
                } elseif(is_array($decoded)) {
                $files = $decoded;
                }

                // Check if any file exists here
                $validFiles = [];
                if(!empty($files)) {
                foreach($files as $file) {
                if(Storage::exists($file)) {
                $validFiles[] = $file;
                }
                }
                }

                if(empty($files)) {
                continue; // No URL at all → don't show label
                }

                if(empty($validFiles)) {
                $invalidDocsExist = true;
                continue; // URL exists but invalid → don't show individual labels
                }

                $validDocsExist = true;
                @endphp

                {{-- Show only valid docs --}}
                <div>
                    <strong>{{ $label }}</strong>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach($validFiles as $file)
                        <img src="{{ route('admin.image', ['path' => 'storage/' . $file]) }}"
                            class="doc-img rounded border cursor-pointer"
                            onclick="openImageModal(this.src)" alt="document">
                        @endforeach
                    </div>
                </div>

                @endforeach



                {{-- Summary Output Rules --}}
                @if($validDocsExist === false)
                @if($invalidDocsExist)
                <div class="mt-2 text-gray-500">No valid documents uploaded</div>
                @else
                <div class="mt-2 text-gray-500">N/A</div>
                @endif
                @endif

            </div>
        </div>


        <script>
            function openImageModal(src) {
                document.getElementById('modalImage').src = src;
                document.getElementById('imageModal').classList.remove('hidden');
                document.getElementById('imageModal').classList.add('flex');
            }

            function closeImageModal() {
                document.getElementById('imageModal').classList.add('hidden');
                document.getElementById('imageModal').classList.remove('flex');
            }
        </script>


    </div>

    <!-- Approval / Await Sections (kept your original inputs, styled) -->
    <div class="border p-5 rounded-lg bg-white shadow-sm mt-5">
        <h2 class="flex items-center text-xl font-bold text-gray-800 mb-4 border-b pb-2">
            <svg xmlns="http://www.w3.org/2000/svg"
                fill="none" viewBox="0 0 24 24" stroke="currentColor"
                class="w-6 h-6 text-blue-600 mr-2">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M5 13l4 4L19 7" />
            </svg>
            Verification Control Panel
        </h2>



        <!-- Approve Form -->


        <section class="mb-4">
            <table class="table-grid w-full text-left">
                <thead>
                    <tr class="bg-gray-200 cursor-pointer" onclick="toggleSection('approval-checklist')">
                        <th class="text-left py-3" colspan="6">✅ Approval Checklist ▼</th>
                    </tr>
                </thead>
                <tbody id="approval-checklist">
                    <tr>
                        <th class="bg-gray-50 w-40 text-left pl-2">Remarks</th>
                        <td colspan="5">
                            <form action="{{ route('admin.approve.user', $user->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" value="on" name="name">
                                <input type="hidden" value="on" name="dob">
                                <input type="hidden" value="on" name="address">

                                <textarea name="remarks" rows="3" class="w-full p-2 border border-gray-300 rounded" style="resize:none;"></textarea>

                                <div class="pt-3">
                                    @if(($user->verified == 0 && $user->unverified == 0) || ($user->verified == 0 && $user->unverified == 1))
                                    <button type="submit" class="btn btn-success action-btn">✅ Approve User</button>
                                    @else
                                    <span class="text-red-600 font-bold">✅ Approved</span>
                                    @endif
                                </div>
                            </form>
                        </td>
                    </tr>

                    @if($user->verified == 1 && $user->unverified == 0)
                    <tr>
                        <td colspan="2" class="pt-3">
                            <form action="{{ route('admin.approve.user', $user->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="action" value="disapprove">
                                <button type="submit" class="btn btn-danger action-btn mt-3">❌ DisApprove User</button>
                            </form>
                        </td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </section>




        <!-- Await Form -->


        <section class="mb-4">
            <form action="{{ route('admin.approve.user', $user->id) }}" method="POST">
                <input type="hidden" name="action" id="action-input" value="await">
                @csrf
                <table class="table-grid w-full text-left">
                    <thead>
                        <tr class="bg-gray-200 cursor-pointer" onclick="toggleSection('await-msg-section')">
                            <th colspan="2" class="py-3 pl-2">📩 Select Await Message ▼</th>
                        </tr>
                    </thead>
                    <tbody id="await-msg-section">
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Name</th>
                            <td>
                                <input type="checkbox" name="name" {{ (isset($user->awaiting) && $user->awaiting->name) ? 'checked' : '' }}> Name
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Address Proof</th>
                            <td>
                                <input type="checkbox" name="dob" {{ (isset($user->awaiting) && $user->awaiting->dob) ? 'checked' : '' }}> Address Proof
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Address</th>
                            <td>
                                <input type="checkbox" name="address" {{ (isset($user->awaiting) && $user->awaiting->address) ? 'checked' : '' }}> Address
                            </td>
                        </tr>

                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Select Message</th>
                            <td>
                                <select id="await_message_select" name="await_message_select" class="w-full p-2 border border-gray-300 rounded">
                                    <option value="">-- Select a message --</option>
                                    @foreach($awaitMessages as $msg)
                                    @php
                                    $displayMsg = str_replace('[[neighbourhood]]', $user->Neighborhood->name ?? 'Not Found', $msg->await_msg);
                                    $isSelected = isset($user->awaiting) && isset($user->awaiting->awaitMsg) && $user->awaiting->awaitMsg->id == $msg->id;
                                    @endphp
                                    <option value="{{ $displayMsg }}" {{ $isSelected ? 'selected' : '' }}>
                                        {!! $displayMsg !!}
                                    </option>
                                    @endforeach
                                </select>

                            </td>
                        </tr>

                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Custom Message</th>
                            <td>
                                <textarea id="custom_await_message" name="custom_await_message" rows="5" class="w-full p-2 border border-gray-300 rounded">
            {!! $user->awaiting->custom_msg ?? '' !!}
        </textarea>
                            </td>
                        </tr>

                        <tr>
                            <td colspan="2" class="pt-3">
                                @if(($user->verified == 0 && $user->unverified == 0) || ($user->verified == 1 && $user->unverified == 0) || $user->unverified == 1 )
                                <button type="submit" name="action" value="await" class="btn btn-danger action-btn">❌ Await User</button>
                                @else
                                <span class="text-red-600 font-bold">❌ Awaited</span>
                                @endif
                                @if($user->unverified == 1 )
                                ❌ User is Already in Await Status
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </form>
        </section>





        <section class="mb-4">
            <form action="{{ route('admin.hold') }}" method="POST">
                @csrf
                <input type="hidden" name="user_id" value="{{ $user->id }}">

                <table class="table-grid w-full text-left mb-4">
                    <thead>
                        <tr class="bg-gray-200 cursor-pointer" onclick="toggleSection('hold-section')">
                            <th colspan="2" class="py-3 pl-2">🚫 Hold Info ▼</th>
                        </tr>
                    </thead>
                    <tbody id="hold-section" class="hidden">
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Hold Status</th>
                            <td>
                                @if($user->hold_status == 1)
                                <span style="color:red;font-weight:700">On Hold</span>
                                @else
                                <span style="color:green;font-weight:700">Not on Hold</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 text-left pl-2">Hold On</th>
                            <td>
                                {{ optional($user->latestHold)->created_at 
                                ? \Carbon\Carbon::parse($user->latestHold->created_at)->format('Y-m-d H:i:s') 
                                : '-' }}
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 text-left pl-2">Hold By</th>
                            <td>{{ $user->latestHold?->holdBy?->username ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 text-left pl-2">Remarks</th>
                            <td>
                                <textarea name="remarks" rows="3" class="w-full p-2 border border-gray-300 rounded">
                                {{ $user->latestHold->remarks ?? null }}
                                </textarea>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" class="pt-3">
                                <div class="flex gap-3">
                                    @if($user->hold_status == 0)
                                    <button type="submit" class="btn btn-danger action-btn">🚫 Put On Hold</button>
                                    @else
                                    <span class="text-red-600 font-bold">🚫 On Hold</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </form>
        </section>

        <section class="mb-4">
            <table class="table-grid w-full text-left mb-4">
                <thead>
                    <tr class="bg-gray-200 cursor-pointer" onclick="toggleSection('await-section')">
                        <th colspan="4" class="py-3 pl-2">ℹ️ Await Info ▼</th>
                    </tr>
                </thead>
            </table>
            <table class="table-grid w-full text-left mb-4 hidden" id="await-section">

                <thead>
                    <tr class="bg-gray-100">
                        <th class="py-2 pl-2 w-20">#</th>
                        <th class="py-2 pl-2">Await On</th>
                        <th class="py-2 pl-2">Await By</th>
                        <th class="py-2 pl-2">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($user->awaitHistories as $index => $history)
                    <tr>
                        <td class="bg-gray-50 pl-2">{{ $index + 1 }}</td>
                        <td class="pl-2">
                            {{ $history->created_at ? $history->created_at->format('d-m-Y H:i') : '-' }}
                        </td>
                        <td class="pl-2">{{ $history->awaitedBy?->username ?? '-' }}</td>
                        <td class="pl-2">
                            {{ $history->custom_msg ?? '' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="pl-2 text-gray-500">No await history found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </section>




        <!-- Awaited Message Section -->


        <p class="mt-2 text-sm text-gray-500">Note: All three checkboxes must be selected to approve the user.</p>

    </div>
    <!-- Transaction satus of the user -->
    @if($user->verified == 1)
    <div class="grid grid-cols-1 md:grid-cols-2 mt-5">

        {{-- Universal Modal --}}
        <div id="universalModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
            <div class="bg-white rounded-xl shadow-lg w-full max-w-5xl relative max-h-[90vh] overflow-y-auto">


                <div class="px-6 py-4 border-b sticky top-0 bg-white z-10">
                    <h2 id="modalTitleuniversalModal" class="text-lg font-semibold"></h2>
                </div>
                <div class="px-6 py-4 overflow-x-auto">
                    <table class="min-w-full border-collapse">
                        <thead id="modalHeaduniversalModal" class="bg-gray-100 text-left sticky top-0 z-5"></thead>
                        <tbody id="modalBodyuniversalModal" class="divide-y"></tbody>
                    </table>
                </div>
                <div class="px-6 py-4 border-t text-right sticky bottom-0 bg-white z-10">
                    <button onclick="closeUniversalModal()" class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Close</button>
                </div>
            </div>
        </div>

        {{-- Total Activity Table --}}
        <div class="border p-4 rounded">
            <h3 class="font-bold text-lg mb-3 bg-gray-200 cursor-pointer p-5" onclick="toggleSection('usertransaction')">
                Total Activity ▼
            </h3>

            <table class="table-grid w-full hidden" id="usertransaction">
                <thead class="sticky-header">
                    <tr class="bg-gray-200">
                        <th class="border-b-2 text-center">Module</th>
                        <th class="border-b-2 text-center">Created</th>
                        <th class="border-b-2 text-center">Joined</th>
                        <th class="border-b-2 text-center">Comments</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- Posts --}}
                    <tr class="bg-white border-b">
                        <td class="border text-center">Posts</td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Posts", ["#","Title","Neighbourhood","Created On","Action"], @json($universalData["posts"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $user->posts->count() }}
                                </div>
                            </a>
                        </td>
                        <td class="border text-center">N/A</td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Post Comments", ["#","Comment","Neighbourhood","Created On","Action"], @json($universalData["post_comments"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $postcomment }}
                                </div>
                            </a>
                        </td>
                    </tr>

                    {{-- Groups --}}
                    <tr class="bg-white border-b">
                        <td class="border text-center">Groups</td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Groups", ["#","Title","Neighbourhood","Created On","Action"], @json($universalData["groups"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $user->groups->count() }}
                                </div>
                            </a>
                        </td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Joined Groups", ["#","Title","Neighbourhood","Joined On","Action"], @json($universalData["group_joins"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $groupjoined }}
                                </div>
                            </a>
                        </td>
                        <td class="border text-center">N/A</td>
                    </tr>

                    {{-- Polls --}}
                    <tr class="bg-white border-b">
                        <td class="border text-center">Polls</td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Polls", ["#","Question","Neighbourhood","Created On","Action"], @json($universalData["polls"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $user->polls->count() }}
                                </div>
                            </a>
                        </td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Voted Polls", ["#","Question","Neighbourhood","Voted On","Action"], @json($universalData["poll_votes"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    voted: {{ $polevoted }}
                                </div>
                            </a>
                        </td>
                        <td class="border text-center">N/A</td>
                    </tr>

                    {{-- Events --}}
                    <tr class="bg-white border-b">
                        <td class="border text-center">Events</td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Events", ["#","Title","Neighbourhood","Created On","Action"], @json($universalData["events"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $user->events->count() }}
                                </div>
                            </a>
                        </td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Joined Events", ["#","Title","Neighbourhood","Joined On","Action"], @json($universalData["event_joins"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $eventjoined }}
                                </div>
                            </a>
                        </td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Event Comments", ["#","Comment","Neighbourhood","Created On","Action"], @json($universalData["event_comments"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $eventcomment }}
                                </div>
                            </a>
                        </td>
                    </tr>

                    {{-- Businesses --}}
                    <tr class="bg-white border-b">
                        <td class="border text-center">Businesses</td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Businesses", ["#","Title","Neighbourhood","Created On","Action"], @json($universalData["businesses"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $user->businesses->count() }}
                                </div>
                            </a>
                        </td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Business Ratings", ["#","Rating","Neighbourhood","Created On","Action"], @json($universalData["business_ratings"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $businessrating }}
                                </div>
                            </a>
                        </td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Business Reviews", ["#","Review","Neighbourhood","Created On","Action"], @json($universalData["business_reviews"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $businessreview }}
                                </div>
                            </a>
                        </td>
                    </tr>

                    {{-- Market Products --}}
                    <tr class="bg-white border-b">
                        <td class="border text-center">Market Products</td>
                        <td class="border text-center">
                            <a href="javascript:;" onclick='openUniversalModal("Market Products", ["#","Title","Neighbourhood","Created On","Action"], @json($universalData["markets"]))'>
                                <div class="report-box__indicator bg-theme-9 text-white px-2 rounded-full">
                                    {{ $user->markets->count() }}
                                </div>
                            </a>
                        </td>
                        <td class="border text-center">N/A</td>
                        <td class="border text-center">N/A</td>
                    </tr>
                </tbody>
            </table>
        </div>





        @endif


        <!-- Address + Account two-column -->
        <div class="grid grid-cols-1 md:grid-cols-2 mt-5">
            <div class="border p-4 rounded">
                <h3 class="font-bold text-lg mb-3 bg-gray-200 cursor-pointer p-5" onclick="toggleSection('AddressDetails')">Address Information ▼</h3>
                <div class="overflow-x">
                    <table class="table-grid w-full hidden" id="AddressDetails">
                        <tbody>
                            @php
                            $addressFields = [
                            'Neighborhood' => $user->Neighborhood->name ?? 'No Neighbourhood Found',
                            'City' => $user->city->name ?? 'No City Found',
                            'State' => $user->state->name ?? 'No State Found',
                            'Country' => $user->country->name ?? 'No Country Found',
                            'Address' => $user->address ?? 'N/A',
                            'Pincode' => $user->pincode ?? 'N/A',
                            'Latitude' => $user->latitude ?? 'N/A',
                            'Longitude' => $user->longitude ?? 'N/A',
                            ];
                            @endphp

                            @foreach($addressFields as $label => $value)
                            <tr>
                                <th class="bg-gray-50 w-40 text-left pl-2">{{ $label }}</th>
                                <td>{{ $value }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="border p-4 rounded mt-5">
                <h3 class="font-bold text-lg mb-3 bg-gray-200 cursor-pointer p-5" onclick="toggleSection('AccooutnDetails')">Account Details ▼</h3>
                <div class="overflow-x">
                    <table class="table-grid w-full hidden" id="AccooutnDetails">
                        <tbody>
                            <tr>
                                <th class="bg-gray-50 w-40 text-left pl-2">Verified</th>
                                <td>{{ $user->verified == 1 ? 'Yes' : 'No' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-gray-50 w-40 text-left pl-2">Verified By</th>
                                <td>
                                    @if($user->approval?->verifiedBy)
                                    {{ $user->approval->verifiedBy->username }}
                                    @elseif($user->referralUsedFor?->referrerUser)
                                    ReferredBy({{ $user->referralUsedFor->referrerUser->name }})
                                    @else
                                    -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-gray-50 w-40 text-left pl-2">Verified On</th>
                                <td>
                                    {{ optional($user->approval)->created_at ? optional($user->approval)->created_at->format('Y-m-d H:i:s') : '-' }}
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-gray-50 w-40 text-left pl-2">Popup Verified</th>
                                <td>{{ $user->popup_verified_status == 1 ? 'Yes' : 'No' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-gray-50 w-40 text-left pl-2">Terms</th>
                                <td>{{ $user->terms == 1 ? 'Accepted' : 'Not Accepted' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-gray-50 w-40 text-left pl-2">Remarks</th>
                                <td>{{ $user->approval->remarks ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-gray-50 w-40 text-left pl-2">Joined On</th>
                                <td>{{ $user->created_at ? $user->created_at->format('Y-m-d') : 'N/A' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>


        <div class="border p-4 rounded mt-5">
            <h3 class="font-bold text-lg mb-3 bg-gray-200 cursor-pointer p-5" onclick="toggleSection('loc')">Current Location ▼</h3>
            <div class="overflow-x">
                <table class="table-grid w-full hidden" id="loc">
                    <tbody>
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">User Location</th>
                            <td class="p-2">
                                {{ $user->currentLocation?->address ?? 'N/A' }}
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Area Name</th>
                            <td class="p-2">
                                {{ $user->forlocation?->address ?? 'N/A' }}
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Map</th>
                            <td class="p-2">
                                <div id="map" class="w-full h-64 rounded border"></div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>


        <div class="border p-4 rounded mt-5">
            <h3 class="font-bold text-lg mb-3 bg-gray-200 cursor-pointer p-5" onclick="toggleSection('userpre')">User Preferences ▼</h3>
            <div class="overflow-x">
                <table class="table-grid w-full hidden" id="userpre">
                    <tbody>
                        <!-- Interests -->
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Interests</th>
                            <td class="p-2">
                                @if($user->interests && $user->interests->count())
                                <ul class="list-disc list-inside">
                                    @foreach($user->interests as $interest)
                                    <li>{{ $interest->interest_name }}</li>
                                    @endforeach
                                </ul>
                                @else
                                <span class="text-gray-500">No interests selected</span>
                                @endif
                            </td>
                        </tr>

                        <!-- Professions -->
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Professions</th>
                            <td class="p-2">
                                @if($user->professions && $user->professions->count())
                                <ul class="list-disc list-inside">
                                    @foreach($user->professions as $profession)
                                    <li>{{ $profession->profession_name }}</li>
                                    @endforeach
                                </ul>
                                @else
                                <span class="text-gray-500">No professions selected</span>
                                @endif
                            </td>
                        </tr>

                        <!-- Reasons -->
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Why Choose</th>
                            <td class="p-2">
                                @if($user->reasons && $user->reasons->count())
                                <ul class="list-disc list-inside">
                                    @foreach($user->reasons as $reason)
                                    <li>{{ $reason->reason_name }}</li>
                                    @endforeach
                                </ul>
                                @else
                                <span class="text-gray-500">No reasons selected</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>


        <div class="border p-4 rounded mt-4">
            <h3 class="font-bold text-lg mb-3 bg-gray-200 cursor-pointer p-5" onclick="toggleSection('userdevices')">
                Devices ▼
            </h3>

            <table class="table-grid w-full hidden" id="userdevices">
                <thead class="sticky-header">
                    <tr class="bg-gray-200">
                        <th class="border-b-2 text-center sticky-header">#</th>
                        <th class="border-b-2 text-center sticky-header">Device ID</th>
                        <th class="border-b-2 text-center sticky-header">Device Model</th>
                        <th class="border-b-2 text-center sticky-header">Platform</th>
                        <th class="border-b-2 text-center sticky-header">IMEI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($user->devices as $index => $device)
                    <tr class="bg-white border-b">
                        <td class="border text-center">{{ $index + 1 }}</td>
                        <td class="border text-center">{{ $device->device_id }}</td>
                        <td class="border text-center">{{ $device->device_model }}</td>
                        <td class="border text-center">{{ $device->device_platform }}</td>
                        <td class="border text-center">{{ $device->device_imei }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4">No devices found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>


        <!-- Process Steps + Documents -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-5">
            <div class="border p-4 rounded">
                <h3 class="font-bold text-lg mb-3 bg-gray-200 cursor-pointer p-5" onclick="toggleSection('process')">Process Steps ▼</h3>
                <table class="table-grid w-full hidden" id="process">
                    <tbody>
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">First Step</th>
                            <td>{!! $user->first_step ? '<span style="color:green;font-weight:700">Completed</span>' : '<span style="color:orange;font-weight:700">Waiting</span>' !!}</td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Second Step</th>
                            <td>{!! $user->second_step ? '<span style="color:green;font-weight:700">Completed</span>' : '<span style="color:orange;font-weight:700">Waiting</span>' !!}</td>
                        </tr>

                        <tr>
                            <th class="bg-gray-50 w-40 text-left pl-2">Third Step</th>
                            <td>{!! $user->third_step ? '<span style="color:green;font-weight:700">Completed</span>' : '<span style="color:orange;font-weight:700">Waiting</span>' !!}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>












    </div>


    {{-- Scripts --}}
    @push('scripts')
    <script>
        function toggleSection(id) {
            const el = document.getElementById(id);
            el.classList.toggle("hidden");
        }

        function openUniversalModal(title, columns, rows) {
            document.getElementById("modalTitleuniversalModal").innerText = title;

            // Table head
            let head = "<tr>";
            columns.forEach(col => head += `<th class="px-4 py-2 border-b">${col}</th>`);
            head += "</tr>";
            document.getElementById("modalHeaduniversalModal").innerHTML = head;

            // Table body
            let body = "";
            rows.forEach((row, i) => {
                body += `<tr class="hover:bg-gray-50">
            <td class="px-4 py-2 border-b text-center">${i+1}</td>
            <td class="px-4 py-2 border-b">${row.title ?? row.question ?? row.name ?? ""}</td>
            <td class="px-4 py-2 border-b">${row.neighbourhood ?? ""}</td>
            <td class="px-4 py-2 border-b">${row.created ?? row.joined ?? ""}</td>
            <td class="px-4 py-2 border-b"><a href="${row.action ?? '#'}" class="text-blue-500 hover:underline">View</a></td>
        </tr>`;
            });
            document.getElementById("modalBodyuniversalModal").innerHTML = body;

            document.getElementById("universalModal").classList.remove("hidden");
        }

        function closeUniversalModal() {
            document.getElementById("universalModal").classList.add("hidden");
        }
    </script>
    @endpush



    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I&libraries=places&callback=initMap" async defer></script>


    <!-- CKEditor CDN -->


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // ensure jQuery exists, otherwise use plain JS fallback
            var $ = window.jQuery;

            function htmlToText(html) {
                // convert HTML string to plain text
                var tmp = document.createElement('div');
                tmp.innerHTML = html || '';
                return tmp.textContent || tmp.innerText || '';
            }

            // Elements
            var select = document.getElementById('await_message_select');
            var textarea = document.getElementById('custom_await_message');

            if (!select || !textarea) return;

            // On change of dropdown -> fill textarea
            select.addEventListener('change', function() {
                var val = select.value || '';
                // select.value could contain HTML. Convert to plain text.
                textarea.value = htmlToText(val);
            });

            // If user types in textarea, clear dropdown selection (so custom stays)
            textarea.addEventListener('input', function() {
                if (select.value) {
                    // Only clear if user actually changed textarea manually (non-empty or differs)
                    // Simple behaviour: always clear the select when user types
                    select.value = '';
                    // If you're using any custom UI that needs to reflect this, trigger change event:
                    if ($) $(select).trigger('change');
                }
            });

            // On page load: if select has a selected option and textarea empty, fill it
            (function fillOnLoad() {
                var current = select.value || '';
                if (current && (!textarea.value || textarea.value.trim() === '')) {
                    textarea.value = htmlToText(current);
                }
            })();
        });
    </script>

    <script>
        function toggleSection(id) {
            const section = document.getElementById(id);
            section.classList.toggle('hidden');
        }
    </script>

    <script>
        // Magnific popup init
        $(document).ready(function() {
            $('.popup-link').magnificPopup({
                type: 'image',
                gallery: {
                    enabled: true
                }
            });
        });

        // inline edit toggle
        document.addEventListener("DOMContentLoaded", function() {
            document.querySelectorAll(".edit-btn").forEach(function(btn) {
                btn.addEventListener("click", function() {
                    const td = btn.closest('td');
                    const view = td.querySelector('.view-mode');
                    const form = td.querySelector('.edit-form');

                    if (!form || !view) return;

                    view.classList.toggle('hidden');
                    form.classList.toggle('hidden');
                    btn.classList.toggle('hidden');
                });
            });
        });


        $('#neighborhood-dropdown').on('change', function() {
            let n_id = $(this).val();
            let user_id = "{{ $user->id }}";

            $.ajax({
                url: "{{ route('admin.neighbouhood_ajax') }}",
                method: "POST",
                data: {
                    n_id: n_id,
                    user_id: user_id,
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    let html = '<ul>';
                    if (response.nearby.length > 0) {
                        response.nearby.forEach(function(item) {
                            html += '<li>' + (item.default_nearby?.name ?? 'Unknown') + '</li>';
                        });
                    } else {
                        html = '<span class="text-gray-500 italic">No default nearby neighborhoods</span>';
                    }
                    html += '</ul>';

                    $('#nearby-neighborhoods-list').html(html);
                }
            });
        });
    </script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Select all action buttons
            document.querySelectorAll(".action-btn").forEach(function(btn) {
                btn.addEventListener("click", function(e) {
                    e.preventDefault(); // default form submit stop

                    // Prefer value attribute, fallback to button text
                    let action = btn.value || btn.innerText.trim();
                    let confirmMessage = `Are you sure you want to ${action}?`;

                    if (confirm(confirmMessage)) {
                        // Agar confirm kiya to actual form submit kare
                        btn.closest("form").submit();
                    }
                });
            });
        });
    </script>


    <script>
 function initMap() {
        const lat = {{ $user->currentLocation?->latitude ?? '0' }};
        const lng = {{ $user->currentLocation?->longitude ?? '0' }};
        const map = new google.maps.Map(document.getElementById("map"), {
            center: { lat: parseFloat(lat), lng: parseFloat(lng) },
            zoom: 14,
        });

        @if($user->currentLocation)
        const marker = new google.maps.Marker({
            position: { lat: parseFloat(lat), lng: parseFloat(lng) },
            map: map,
            title: "{{ $user->currentLocation->area }}"
        });
        @endif
    }
</script>







    @endsection
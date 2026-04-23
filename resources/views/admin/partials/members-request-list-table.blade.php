<style>
    /* Top headers sticky styles */
    .sticky-header {
        position: sticky;
        top: 0;
        z-index: 10;
        background: #f3f4f6;
    }

    /* First column (# and Member) sticky styles */
    .sticky-column {
        position: sticky;
        left: 0;
        z-index: 11;
        background: #f3f4f6;
    }

    /* When both header and column are sticky */
    .sticky-header.sticky-column {
        z-index: 12;
    }
</style>

<style>
    /* ===== MODAL STYLES - COMPLETELY FIXED DESIGN ===== */

    /* Modal base */
    #conversationModal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 99999;
        display: none;
    }

    /* Modal when visible */
    #conversationModal:not(.hidden) {
        display: block !important;
    }

    /* Modal backdrop */
    #conversationModal .fixed.inset-0.bg-gray-500 {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        left: 0;
        background-color: rgba(0, 0, 0, 0.5) !important;
        z-index: 99999;
    }

    /* Modal container - FIXED CENTERING */
    #conversationModal .flex.items-end.justify-center {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        z-index: 100000 !important;
        padding: 1rem !important;
        margin: 0 !important;
        pointer-events: none;
    }

    /* Modal content wrapper */
    #conversationModal .inline-block {
        position: relative !important;
        z-index: 100001 !important;
        width: 100% !important;
        max-width: 600px !important;
        margin: 0 auto !important;
        pointer-events: auto;
        transform: none !important;
        background: transparent;
    }

    /* White content box - FIXED */
    #conversationModal .bg-white {
        background-color: #ffffff !important;
        border-radius: 12px !important;
        padding: 24px !important;
        width: 100% !important;
        max-height: 85vh !important;
        overflow-y: auto !important;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25) !important;
        border: 1px solid #e5e7eb !important;
        margin: 0 !important;
    }

    /* Modal Header */
    #conversationModal .flex.justify-between.items-center.mb-4 {
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        margin-bottom: 20px !important;
        padding-bottom: 12px !important;
        border-bottom: 1px solid #e5e7eb !important;
    }

    #conversationModal #modal-title {
        font-size: 1.25rem !important;
        font-weight: 600 !important;
        color: #111827 !important;
        margin: 0 !important;
    }

    #conversationModal #userName {
        color: #2563eb !important;
        font-weight: 600 !important;
    }

    /* Close button */
    #conversationModal button[onclick="closeConversationModal()"] {
        background: transparent !important;
        border: none !important;
        padding: 4px !important;
        cursor: pointer !important;
        color: #6b7280 !important;
    }

    #conversationModal button[onclick="closeConversationModal()"]:hover {
        color: #374151 !important;
        background: transparent !important;
    }

    #conversationModal button[onclick="closeConversationModal()"] svg {
        width: 24px !important;
        height: 24px !important;
    }

    /* Tabs - FIXED */
    #conversationModal .border-b.border-gray-200 {
        border-bottom: 1px solid #e5e7eb !important;
        margin-bottom: 20px !important;
    }

    #conversationModal nav.flex {
        display: flex !important;
        gap: 2rem !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    #tab-history,
    #tab-add {
        background: transparent !important;
        border: none !important;
        padding: 8px 0 !important;
        font-size: 0.875rem !important;
        font-weight: 500 !important;
        cursor: pointer !important;
        transition: all 0.2s !important;
        position: relative !important;
        margin: 0 !important;
    }

    /* Active tab styling - BLUE for active tab */
    .tab-active {
        color: #2563eb !important;
        border-bottom: 2px solid #2563eb !important;
    }

    /* Inactive tab styling - GRAY for inactive tabs */
    .tab-inactive {
        color: #6b7280 !important;
        border-bottom: 2px solid transparent !important;
    }

    .tab-inactive:hover {
        color: #374151 !important;
        border-bottom-color: #d1d5db !important;
    }

    /* History Tab Content */
    #history-tab {
        display: block !important;
    }

    #history-tab.hidden {
        display: none !important;
    }

    #conversationHistory {
        max-height: 400px !important;
        overflow-y: auto !important;
        padding: 8px !important;
    }

    /* Conversation Items */
    #conversationHistory .border.rounded-lg {
        border: 1px solid #e5e7eb !important;
        border-radius: 8px !important;
        padding: 16px !important;
        margin-bottom: 12px !important;
        background-color: #ffffff !important;
    }

    #conversationHistory .border.rounded-lg.bg-yellow-50 {
        background-color: #fffbeb !important;
        border-color: #fcd34d !important;
    }

    #conversationHistory .flex.justify-between.items-start {
        display: flex !important;
        justify-content: space-between !important;
        align-items: flex-start !important;
        margin-bottom: 8px !important;
    }

    #conversationHistory .font-medium {
        font-weight: 500 !important;
        color: #111827 !important;
    }

    #conversationHistory .bg-gray-100 {
        background-color: #f3f4f6 !important;
        padding: 4px 8px !important;
        border-radius: 9999px !important;
        font-size: 0.75rem !important;
        color: #4b5563 !important;
    }

    #conversationHistory .text-gray-500 {
        color: #6b7280 !important;
        font-size: 0.75rem !important;
    }

    #conversationHistory .text-gray-700 {
        color: #374151 !important;
        font-size: 0.875rem !important;
        line-height: 1.5 !important;
        margin: 0 !important;
    }

    /* Empty State */
    #conversationHistory .text-center.py-4 {
        text-align: center !important;
        padding: 32px 16px !important;
        color: #9ca3af !important;
        font-size: 0.875rem !important;
    }

    /* Add Note Tab - FIXED */
    #add-tab {
        display: block !important;
    }

    #add-tab.hidden {
        display: none !important;
    }

    /* Form Elements */
    #addConversationForm {
        width: 100% !important;
    }

    #addConversationForm .mb-4 {
        margin-bottom: 20px !important;
    }

    #addConversationForm label {
        display: block !important;
        font-size: 0.875rem !important;
        font-weight: 500 !important;
        color: #374151 !important;
        margin-bottom: 8px !important;
    }

    #addConversationForm select,
    #addConversationForm textarea {
        width: 100% !important;
        padding: 10px 12px !important;
        border: 1px solid #d1d5db !important;
        border-radius: 8px !important;
        font-size: 0.875rem !important;
        color: #111827 !important;
        background-color: #ffffff !important;
        transition: all 0.2s !important;
    }

    #addConversationForm select {
        cursor: pointer !important;
        appearance: none !important;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e") !important;
        background-position: right 8px center !important;
        background-repeat: no-repeat !important;
        background-size: 20px 20px !important;
        padding-right: 40px !important;
    }

    #addConversationForm select:focus,
    #addConversationForm textarea:focus {
        outline: none !important;
        border-color: #2563eb !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1) !important;
    }

    #addConversationForm textarea {
        resize: vertical !important;
        min-height: 100px !important;
    }

    /* Button Container - FIXED */
    #addConversationForm .flex.justify-end {
        display: flex !important;
        justify-content: flex-end !important;
        gap: 12px !important;
        margin-top: 24px !important;
        padding-top: 16px !important;
        border-top: 1px solid #e5e7eb !important;
    }

    /* Cancel Button */
    #addConversationForm button[type="button"] {
        background-color: #f3f4f6 !important;
        color: #374151 !important;
        padding: 10px 20px !important;
        border-radius: 8px !important;
        font-weight: 500 !important;
        font-size: 0.875rem !important;
        border: none !important;
        cursor: pointer !important;
        transition: all 0.2s !important;
        min-width: 100px !important;
    }

    #addConversationForm button[type="button"]:hover {
        background-color: #e5e7eb !important;
    }

    /* Save Button - FIXED */
    #saveConversationBtn {
        background-color: #2563eb !important;
        color: white !important;
        padding: 10px 20px !important;
        border-radius: 8px !important;
        font-weight: 500 !important;
        font-size: 0.875rem !important;
        border: none !important;
        cursor: pointer !important;
        transition: all 0.2s !important;
        min-width: 140px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    #saveConversationBtn:hover {
        background-color: #1d4ed8 !important;
    }

    #saveConversationBtn:disabled {
        opacity: 0.5 !important;
        cursor: not-allowed !important;
    }

    /* Loading Spinner */
    #saveConversationBtn svg {
        width: 20px !important;
        height: 20px !important;
        margin: 0 auto !important;
    }

    /* Modal-open body class */
    .modal-open {
        overflow: hidden !important;
    }

    /* Animation */
    #conversationModal .transform {
        transition: transform 0.3s ease-out !important;
    }

    /* Loading spinner animation */
    @keyframes spin {
        from {
            transform: rotate(0deg);
        }

        to {
            transform: rotate(360deg);
        }
    }

    .animate-spin {
        animation: spin 1s linear infinite !important;
    }

    /* Ensure all text is visible */
    #conversationModal * {
        box-sizing: border-box;
    }

    /* Responsive adjustments */
    @media (max-width: 640px) {
        #conversationModal .bg-white {
            padding: 16px !important;
            max-height: 90vh !important;
        }

        #conversationModal nav.flex {
            gap: 1rem !important;
        }

        #addConversationForm .flex.justify-end {
            flex-direction: column-reverse !important;
        }

        #addConversationForm button {
            width: 100% !important;
        }
    }
</style>
<div class="preview">
    <!-- Only show messages if they exist -->
    @if (session()->has('success') || session()->has('error'))
        <div class="mb-4">
            @if (session('success'))
                <p class="text-green-600">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p class="text-red-600">{{ session('error') }}</p>
            @endif
        </div>
    @endif
    <div class="overflow-x-auto">
        <table id="userTable" class="table">
            <thead class="sticky-header">
                <tr class="bg-gray-200">
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header sticky-column">#
                    </th>
                    <th class="border dark:border-dark-5 whitespace-nowrap sticky-header">Username</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Status</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Action</th>
                    <th class="border dark:border-dark-5 whitespace-nowrap sticky-header">Neighborhood</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">City</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Device Platform
                    </th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Location Service
                    </th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">User INit</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">1st Step</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">2nd Step</th>
                    <th class="border dark:border-dark-5 whitespace-nowrap sticky-header">Phone</th>
					<th class="border dark:border-dark-5 whitespace-nowrap sticky-header">Doc Status</th>
                    <th class="border dark:border-dark-5 whitespace-nowrap sticky-header">Last Conversation</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Created On</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Awaited On</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Awaited By</th>
                    <th class="border dark:border-dark-5 whitespace-nowrap sticky-header">From Location</th>
                    <th class="border dark:border-dark-5 whitespace-nowrap sticky-header">For Location</th>
                    <th class="border dark:border-dark-5 whitespace-nowrap sticky-header">User Log</th>
                    <th class="border dark:border-dark-5 whitespace-nowrap sticky-header">Email</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Area_Search</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Area_City</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Device ID</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Device Model</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Last Device Login
                    </th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Last Activity</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Updated At</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $key => $user)
                    <tr class="bg-white border">
                        <td class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header sticky-column">
                            {{ $key + 1 }}</td>
                        <td class="border dark:border-dark-5 whitespace-nowrap sticky-header sticky-column">
                            {{ $user->name ?: $user->first_name . ' ' . $user->last_name }}
                        </td>

                        <td class="border text-center whitespace-nowrap">
                            @if ($user->status == 0)
                                <span class="flex items-center justify-center text-theme-6">
                                    <i data-feather="minus-circle" class="w-4 h-4 mr-2"></i> Deactivated
                                </span>
                            @elseif($user->hold_status == 1)
                                <span class="flex items-center justify-center text-theme-9">
                                    <i data-feather="pause-circle" class="w-4 h-4 mr-2"></i> Hold
                                </span>
                            @elseif($user->verified == 1)
                                {{-- Active users should NOT show as reachout even if they have reachout requests --}}
                                @if ($user->activeReachoutRequest)
                                    <span class="flex items-center justify-center" style="color:purple;">
                                        <i data-feather="map-pin" class="w-4 h-4 mr-2"></i> Reachout
                                    </span>
                                @else
                                    <span class="flex items-center justify-center text-theme-9">
                                        <i data-feather="check-square" class="w-4 h-4 mr-2"></i> Active
                                    </span>
                                @endif
                            @elseif($user->unverified == 1)
                                <span class="flex items-center justify-center text-theme-1">
                                    <i data-feather="alert-circle" class="w-4 h-4 mr-2"></i> Awaited
                                </span>
                            @elseif($user->activeReachoutRequest)
                                {{-- User has reachout request AND is not active/awaited/hold/deactivated --}}
                                <span class="flex items-center justify-center" style="color:purple;">
                                    <i data-feather="map-pin" class="w-4 h-4 mr-2"></i> Reachout
                                </span>
                            @elseif($user->first_step == 1 && $user->second_step == 1 && $user->verified == 0)
                                <span class="flex items-center justify-center" style="color:orange;">
                                    <i data-feather="clock" class="w-4 h-4 mr-2"></i> Pending
                                </span>
                            @else
                                <span class="flex items-center justify-center text-theme-6">
                                    <i data-feather="x-circle" class="w-4 h-4 mr-2"></i> Incomplete
                                </span>
                            @endif
                        </td>

                        <td class="border text-center whitespace-nowrap">
                            <a class="flex items-center text-theme-1 mr-3"
                                href="{{ route('admin.member_details', array_merge(['id' => $user->id, 'from' => 'members_request'], request()->only('page'))) }}">
                                <i data-feather="eye" class="w-4 h-4 mr-1"></i> View
                            </a>
                        </td>
                        <td class="border whitespace-nowrap">{{ $user->Neighborhood->name ?? ' ' }}</td>
                        <td class="border text-center whitespace-nowrap">
                            @php
                                $cityName = '';

                                // First priority: Check user's own city relationship (City model)
								if ($user->city && $user->city->name) {
									$cityName = $user->city->name;
								}
								// Second priority: Check neighborhood request's city
                                elseif (
                                    $user->neighborhoodRequests &&
                                    $user->neighborhoodRequests->city &&
                                    $user->neighborhoodRequests->city->name
                                ) {
                                    $cityName = $user->neighborhoodRequests->city->name;
                                }
                                // Third priority: Check from forlocation (reachout = 0)
                                elseif (
                                    $user->forlocation &&
                                    $user->forlocation->city &&
                                    $user->forlocation->city->name
                                ) {
                                    $cityName = $user->forlocation->city->name;
                                }
                                // Fourth priority: Check from active reachout request
                                elseif (
                                    $user->activeReachoutRequest &&
                                    $user->activeReachoutRequest->city &&
                                    $user->activeReachoutRequest->city->name
                                ) {
                                    $cityName = $user->activeReachoutRequest->city->name;
                                }
                            @endphp
                            {{ $cityName }}
                        </td>
                        <td class="border text-center whitespace-nowrap">
                            {{ $user->latestDevice?->device_platform ?? ' ' }}</td>
                        <td class="border text-center whitespace-nowrap">
                            {{ isset($user->currentLocation) && $user->currentLocation && $user->currentLocation->latitude && $user->currentLocation->longitude ? 'ON' : 'OFF' }}
                        </td>
                        <td class="border text-center whitespace-nowrap">
                            @if ($user->init_status == 1)
                                <span class="flex items-center justify-center text-theme-9">
                                    <i data-feather="check-square" class="w-4 h-4 mr-2"></i> User In
                                </span>
                            @endif
                        </td>
                        <td class="border text-center whitespace-nowrap">
                            @if ($user->first_step == 1)
                                <span class="flex items-center justify-center text-theme-9">
                                    <i data-feather="check-square" class="w-4 h-4 mr-2"></i> Completed
                                </span>
                            @endif
                        </td>
                        <td class="border text-center whitespace-nowrap">
                            @if ($user->second_step == 1)
                                <span class="flex items-center justify-center text-theme-9">
                                    <i data-feather="check-square" class="w-4 h-4 mr-2"></i> Completed
                                </span>
                            @endif
                        </td>
                        <td class="border whitespace-nowrap">{{ $user->phone_no }}</td>
						<td class="border whitespace-nowrap"> 
							@if ($user->doc_status == 1)
								<span class="flex items-center justify-center text-theme-9">
										<i data-feather="check-square" class="w-4 h-4 mr-2"></i> Doc Uploaded
								</span>{{ $user->phone_no }}
							@else
								<span class="flex items-center justify-center text-theme-6">
									<i data-feather="x-circle" class="w-4 h-4 mr-2"></i> Do it later
								</span>
							@endif
						</td>
                        <td class="border" style="max-width: 200px;">
                            @php
                                $latestConv = $user->latestConversation;
                            @endphp

                            @if ($latestConv)
                                <div style="max-width: 200px;">
                                    <div class="text-xs text-gray-500">
                                        {{ $latestConv->formatted_created_at }}
                                    </div>
                                    <div class="text-sm text-gray-600"
                                        style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"
                                        title="{{ $latestConv->message }}">
                                        {{ $latestConv->message }}
                                    </div>
                                    <div class="text-xs">
                                        By: {{ $latestConv->admin->username ?? 'Unknown' }}
                                        <span class="ml-1 px-1 bg-gray-200 rounded text-xs">
                                            {{ ucfirst($latestConv->type) }}
                                        </span>
                                    </div>
                                </div>
                            @else
                            @endif

                            <button
                                onclick="openConversationModal({{ $user->id }}, '{{ addslashes($user->name ?? $user->first_name . ' ' . $user->last_name) }}')"
                                class="mt-1 text-xs text-blue-600 hover:text-blue-800 flex items-center">
                                <i data-feather="message-circle" class="w-3 h-3 mr-1"></i>
                                View All ({{ $user->total_conversations ?? 0 }})
                            </button>
                        </td>
                        <td class="border text-center whitespace-nowrap">
                            {{ $user->created_at->format('d-m-y H:i:s') }}</td>
                        <td class="border text-center whitespace-nowrap">
                            {{ optional($user->awaiting)->created_at ? optional($user->awaiting)->created_at->format('d-m-y H:i:s') : ' ' }}
                        </td>
                        <td class="border text-center whitespace-nowrap">
                            {{ $user->awaiting?->awaitBy?->username ?? ' ' }}
                        </td>
                        <td class="border whitespace-nowrap">{{ $user->currentLocation?->address ?? ' ' }}</td>
                        <td class="border whitespace-nowrap">
                            @if (optional($user->neighborhoodRequests)->autosearch == 0)
                                {{ $user->neighborhoodRequests?->area ?? '' }}
                            @endif


                        </td>
                        <td class="border whitespace-nowrap">
                            <a href="{{ route('admin.user.logs', $user->id) }}"
                                class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 text-xs font-semibold rounded hover:bg-blue-200 transition">
                                <i class="fas fa-eye mr-1"></i> View Logs
                            </a>
                        </td>

                        <td class="border whitespace-nowrap">{{ $user->email }}</td>

                        <td class="border whitespace-nowrap">
                            @if (optional($user->neighborhoodRequests)->autosearch == 0)
                                {{ $user->neighborhoodRequests?->area ?? '' }}
                            @endif


                        </td>
                        <td class="border text-center whitespace-nowrap">
                            {{ $user->neighborhoodRequests?->city->name ?? ' ' }}</td>
                        <td class="border text-center whitespace-nowrap">{{ $user->latestDevice?->device_id ?? ' ' }}
                        </td>
                        <td class="border text-center whitespace-nowrap">
                            {{ $user->latestDevice?->device_model ?? ' ' }}</td>

                        <td class="border text-center whitespace-nowrap">
                            {{ $user->latestDevice?->created_at->format('d-m-Y H:i:s') ?? ' ' }}</td>
                        <td class="border text-center whitespace-nowrap">
                            {{ optional($user->user_updated_at ? $user->updated_at : $user->created_at)?->format('d-m-Y H:i:s') ?? '' }}
                        </td>
                        <td class="border text-center whitespace-nowrap">
                            @php
                                $latestStepAt = collect([
                                    $user->first_step_at,
                                    $user->second_step_at,
                                    $user->third_step_at,
                                ])
                                    ->filter()
                                    ->max();
                            @endphp

                            @if ($latestStepAt)
                                {{ \Carbon\Carbon::parse($latestStepAt)->format('d-m-Y H:i:s') }}
                            @else
                                N/A
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>

        </table>


    </div>
    <div class="mt-4">
        {{ $users->links() }}
    </div>


</div>

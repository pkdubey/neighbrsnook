<style>
    /* Top headers stick hone ke liye */
    .sticky-header {
        position: sticky;
        top: 0;
        z-index: 10;
        background: #f8f9fa;
        /* ya jo bhi bg chahiye */
    }

    /* First column (# and Member) stick hone ke liye */
    .sticky-column {
        position: sticky;
        left: 0;
        z-index: 11;
        background: #f3f4f6;
        /* taaki overlap clear lage */
    }

    /* Agar dono lagaye ho (# wale cell me header + column dono) */
    .sticky-header.sticky-column {
        z-index: 12;
        /* sabse upar */
    }
</style>
<div class="preview">
	<!-- Only show messages if they exist -->
    @if(session()->has('success') || session()->has('error'))
        <div class="mb-4">
            @if(session('success'))
                <p class="text-green-600">{{ session('success') }}</p>
            @endif
            @if(session('error'))
                <p class="text-red-600">{{ session('error') }}</p>
            @endif
        </div>
    @endif
    <div class="overflow-x-auto">
        <table id="userTable" class="table">
            <thead class="sticky-header">
                <tr class="bg-gray-200">
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header sticky-column">#</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Member</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Status</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Action</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Neighborhood</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">City</th>
					<th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Device Platform</th>
					<th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Location Service</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Phone</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Created On</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Verified On</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Verified By</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Email</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Device ID</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Device Model</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Last Device Login</th>
					<th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Last Activity</th>
                    <th class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header">Updated At</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $key => $user)
                <tr class="bg-white border">
                    <td class="border dark:border-dark-5 text-center whitespace-nowrap sticky-header sticky-column">{{ $loop->iteration }}</td>
                    <td class="border dark:border-dark-5 whitespace-nowrap sticky-header sticky-column">
                        {{ $user->name ?: $user->first_name . ' ' . $user->last_name }}
                    </td>
                    <td class="border text-center whitespace-nowrap">
                        @if($user->first_step == 1 && $user->second_step == 1 && $user->third_step == 1 && $user->verified == 0)
                        <span class="flex items-center justify-center text-theme-9">
                            <i data-feather="check-square" class="w-4 h-4 mr-2"></i> Pending
                        </span>
                        @elseif($user->first_step == 0 || $user->second_step == 0 || $user->third_step == 0)
                        <span class="flex items-center justify-center text-theme-6">
                            <i data-feather="x-circle" class="w-4 h-4 mr-2"></i>
                        </span>
                        @elseif($user->verified == 1)
                        <span class="flex items-center justify-center text-theme-9">
                            <i data-feather="check-square" class="w-4 h-4 mr-2"></i> Active
                        </span>
                        @endif
                    </td>
                    <td class="border text-center whitespace-nowrap">
                        <a class="flex items-center text-theme-1 mr-3"
                            href="{{ route('admin.member_details', array_merge(['id' => $user->id, 'from' => 'members'], request()->only('page'))) }}">
                            <i data-feather="eye" class="w-4 h-4 mr-1"></i> View
                        </a>
                    </td>
                    <td class="border text-center whitespace-nowrap">{{ $user->Neighborhood->name ?? 'No Neighbourhood Found' }}</td>
                    <td class="border text-center whitespace-nowrap">
						@php
							$cityName = '';
							
							// First priority: Check user's own city relationship (City model)
							if ($user->city && $user->city->name) {
								$cityName = $user->city->name;
							}
							// Second priority: Check neighborhood request's city
							elseif ($user->neighborhoodRequests && $user->neighborhoodRequests->city && $user->neighborhoodRequests->city->name) {
								$cityName = $user->neighborhoodRequests->city->name;
							}
							// Third priority: Check from forlocation (reachout = 0)
							elseif ($user->forlocation && $user->forlocation->city && $user->forlocation->city->name) {
								$cityName = $user->forlocation->city->name;
							}
							// Fourth priority: Check from active reachout request
							elseif ($user->activeReachoutRequest && $user->activeReachoutRequest->city && $user->activeReachoutRequest->city->name) {
								$cityName = $user->activeReachoutRequest->city->name;
							}
						@endphp
						{{ $cityName }}
					</td>
					 <td class="border text-center whitespace-nowrap">{{ $user->latestDevice?->device_platform ?? 'N/A' }}</td>
					 <td class="border text-center whitespace-nowrap">
                            {{ isset($user->currentLocation) && $user->currentLocation && $user->currentLocation->latitude && $user->currentLocation->longitude ? 'ON' : 'OFF' }}
                        </td>
                    <td class="border text-center whitespace-nowrap">{{ $user->phone_no }}</td>
                    <td class="border text-center whitespace-nowrap">{{ $user->created_at->format('d-m-y H:i:s') }}</td>
                    <td class="border text-center whitespace-nowrap">
                        {{ optional($user->approval)->created_at ? optional($user->approval)->created_at->format('d-m-y H:i:s') : '-' }}
                    </td>
                    <td class="border text-center whitespace-nowrap">
						@if($user->approval?->verifiedBy)
							{{ $user->approval->verifiedBy->username }}
						@elseif($user->referralUsedFor?->referrerUser)
							ReferredBy({{ $user->referralUsedFor->referrerUser->name }})
						@else
							-
						@endif
					</td>
                    <td class="border text-center whitespace-nowrap">{{ $user->email }}</td>
                    <td class="border text-center whitespace-nowrap">{{ $user->latestDevice?->device_id ?? 'N/A' }}</td>
                    <td class="border text-center whitespace-nowrap">{{ $user->latestDevice?->device_model ?? 'N/A' }}</td>
                   
                    <td class="border text-center whitespace-nowrap">
                        {{ $user->latestDevice?->created_at->format('d-m-y H:i:s') ?? 'N/A' }}
                    </td>
					<td class="border text-center whitespace-nowrap">
                        {{ optional($user->user_updated_at ? $user->updated_at : $user->created_at)?->format('d-m-y H:i:s') ?? '' }}
                    </td>
                    <td class="border text-center whitespace-nowrap">
						@php
							$latestStepAt = collect([
								$user->first_step_at,
								$user->second_step_at,
								$user->third_step_at
							])->filter()->max();
						@endphp
						
						@if($latestStepAt)
							{{ \Carbon\Carbon::parse($latestStepAt)->format('d-m-y H:i:s') }}
						@else
							N/A
						@endif
					</td>
                </tr>
                @empty
                <tr>
                    <td colspan="16" class="text-center text-red-500">No Members Found</td>
                </tr>
                @endforelse
            </tbody>

        </table>
    </div>

    @if(method_exists($users, 'links'))
    <div class="mt-4">
        {{ $users->links() }}
    </div>
    @endif
</div>
<style>
    /* Top headers stick hone ke liye */
    .sticky-header {
        position: sticky;
        top: 0;
        z-index: 10;
        background: #f3f4f6;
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
        <table class="table">
            <thead class="sticky-header">
                <tr class="bg-gray-200">
                    <th class="border-b-2 text-center">#</th>
                    <th class="border-b-2 whitespace-nowrap sticky-header">Username</th>
                    <th class="border-b-2 text-center">Email</th>
                    <th class="border-b-2 text-center">Phone</th>
                    <th class="border-b-2 text-center">Address</th>
                    <th class="border-b-2 text-center">City</th>
                    <th class="border-b-2 text-center">State</th>
                    <th class="border-b-2 text-center">Requested Neighborhood</th>
                    <th class="border-b-2 text-center">Available Neighborhood</th>
                    <th class="border-b-2 text-center">Status</th>
                    <th class="border-b-2 text-center">Joined Date</th>
                    <th class="border-b-2 text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                <tr class="bg-white border-b">
                    <td class="border px-4 py-2">{{ $loop->iteration }}</td>
                    <td class="border whitespace-nowrap sticky-header sticky-column">{{ $user->name ?: $user->first_name . ' ' . $user->last_name }}</td>
                    <td class="border text-center">{{ $user->email }}</td>
                    <td class="border text-center">{{ $user->phone_no }}</td>
                    <!-- Address Column -->
					<td class="border text-center">
						@if($user->activeReachoutRequest)
							{{ $user->activeReachoutRequest->area }} {{ $user->activeReachoutRequest->city->name ?? ' ' }} {{ $user->activeReachoutRequest->state->name ?? '' }}, {{ $user->activeReachoutRequest->pincode }}
							
						@else
							<span class="text-gray-500">No Address Found</span>
						@endif
					</td>
					
					<!-- City Column -->
					<td class="border text-center">
						@if($user->activeReachoutRequest && $user->activeReachoutRequest->city)
							{{ $user->activeReachoutRequest->city->name  ?? '-'}}
						@else
							<span class="text-gray-500">No City Found</span>
						@endif
					</td>
					
					<!-- State Column (Add this if you want) -->
					<td class="border text-center">
						@if($user->activeReachoutRequest && $user->activeReachoutRequest->state)
							{{ $user->activeReachoutRequest->state->name ?? '-'}}
						@else
							<span class="text-gray-500">No State Found</span>
						@endif
					</td>
					
                    <td class="border text-center">
                        {{ $user->activeReachoutRequest->area ?? 'No Request Found' }}
                    </td>
                    <td class="border text-center">
                        @if($user->neigh_avail_id)
                        <a href="{{ route('neighborhood.edit', $user->neigh_avail_id) }}"
                            class="text-blue-600 hover:text-blue-800 underline">
                            {{ $user->available_neighbourhood }}
                        </a>
                        @else
                        <span class="text-gray-500">N/A</span>
                        @endif
                    </td>

                    <td class="border text-center">
                        {{ $user->activeReachoutRequest ? 'Pending' : 'N/A' }}
                    </td>
                    <td class="border text-center">{{ $user->created_at->format('d-m-y') }}</td>
                    <td class="border text-center">
                        <a href="{{ route('admin.showReachout', $user->id) }}" class="text-theme-1 flex items-center">
                            <i data-feather="eye" class="w-4 h-4 mr-1"></i> View
                        </a>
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
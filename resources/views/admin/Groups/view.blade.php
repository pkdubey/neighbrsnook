@extends('admin.layout.app')
@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">GROUP DETAILS</h2>
	</div>
        <div class="p-5 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Basic Info -->
                <div class="border p-4 rounded">
                    <h3 class="font-bold text-xl text-info mb-3">Basic Information</h3>
                    <table class="w-full border border-gray-300 text-base">
                        <tbody>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/3">Group ID</th>
                                <td class="p-2 font-bold">{{ $group->id ?? '-' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100">Group Name</th>
                                <td class="p-2 font-bold">{{ $group->name ?? '-' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100">Creator</th>
                                <td class="p-2">{{ $group->creator->name ?? '-' }} </td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100">Description</th>
                                <td class="p-2">{{ $group->description ?? 'N/A' }}</td>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100">Image</th>
                                <td class="p-2">
                                    @if($group->image)
                                    <img src="{{ asset('storage/'.$group->image) }}" alt="Group Image" class="w-20 h-20 object-cover">
                                    @endif
                                </td>
                            </tr>

                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100">Status</th>
                                <td class="p-2">
                                    <span class="{{ $group->status == 1 ? 'text-success font-bold' : 'text-danger font-bold' }}">
                                        {{ $group->status == 1 ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Neighborhood Info -->
                <div class="border p-4 rounded">
                    <h3 class="font-bold text-xl text-info mb-3">Neighborhood Information</h3>
                    <table class="w-full border border-gray-300 text-base">
                        <tbody>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100">Neighborhood</th>
                                <td class="p-2">{{ $group->neighborhood->name ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100">City</th>
                                <td class="p-2">{{ $group->neighborhood->city->name ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100">State</th>
                                <td class="p-2">{{ $group->neighborhood->state->name ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100">Country</th>
                                <td class="p-2">{{ $group->neighborhood->country->name ?? 'N/A' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Members Info -->
            <div class="border p-4 rounded">
                <h3 class="font-bold text-xl text-info mb-3">Group Members</h3>
                <table class="w-full border border-gray-300 text-base">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="p-2 font-semibold bg-gray-100">Member Name</th>
                            <th class="p-2 font-semibold bg-gray-100">Role</th>
                            <th class="p-2 font-semibold bg-gray-100">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group->members as $member)
                        <tr class="border-b border-gray-200">
                            <td class="p-2">{{ $member->user->first_name ?? '-' }} {{ $member->user->last_name ?? '' }}</td>
                            <td class="p-2">{{ $member->role ?? 'N/A' }}</td>
                            <td class="p-2">
                                <span class="{{ $member->status == 'active' ? 'text-success' : 'text-danger' }}">
                                    {{ ucfirst($member->status) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Group Chats -->
            <div class="border p-4 rounded">
                <h3 class="font-bold text-xl text-info mb-3">Group Chats</h3>
                <table class="w-full border border-gray-300 text-base">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="p-2 font-semibold bg-gray-100">Sender</th>
                            <th class="p-2 font-semibold bg-gray-100">Message</th>
                            <th class="p-2 font-semibold bg-gray-100">Sent At</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group->chats as $chat)
                        <tr class="border-b border-gray-200">
                            <td class="p-2">{{ $chat->user->first_name ?? '-' }} {{ $chat->user->last_name ?? '' }}</td>
                            <td class="p-2">{{ $chat->message ?? 'N/A' }}</td>
                            <td class="p-2">{{ $chat->created_at->format('d-m-Y H:i') ?? 'N/A' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Activation / Deactivation -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                <div class="border p-4 rounded">
                    <h3 class="font-bold text-xl text-info mb-3">Activation / Deactivation</h3>
                    <table class="w-full border border-gray-300 text-base">
                        <tbody>
                            <tr class="border-b border-gray-200">
                                <td colspan="2" class="text-center">
                                    <!-- Button to Activate or Deactivate based on the group status -->
                                    @if($group->status == 1)
                                    <!-- If status is 1 (Active), show Deactivate option -->
                                    <form action="{{ route('group.status') }}" method="POST" class="inline-block">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $group->id }}">
                                        <div class="mb-3">
                                            <label for="remarks" class="form-label">Remarks (Optional)</label>
                                            <textarea name="remarks" id="remarks" class="form-control" rows="3"></textarea>
                                        </div>
                                        <button type="submit" name="action" value="await" class="btn btn-danger fw-bold">
                                            ❌ Deactivate
                                        </button>
                                    </form>
                                    @else
                                    <!-- If status is 0 (Inactive), show Activate option -->
                                    <form action="{{ route('group.status') }}" method="POST" class="inline-block">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $group->id }}">
                                        <button type="submit" name="action" value="approve" class="btn btn-success fw-bold">
                                            ✅ Activate
                                        </button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
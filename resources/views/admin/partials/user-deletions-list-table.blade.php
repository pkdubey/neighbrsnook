<div class="preview">
    <div class="overflow-x-auto">
        <table class="table">
            <thead class="sticky-header">
                <tr class="bg-gray-200">
                    <th class="border-b-2 text-center">#</th>
                    <th class="border-b-2 text-center">User Name</th>
                    <th class="border-b-2 text-center">Email</th>
                    <th class="border-b-2 text-center">Phone</th>
                    <th class="border-b-2 text-center">Requested At</th>
                    <th class="border-b-2 text-center">Scheduled Deletion</th>
                    <th class="border-b-2 text-center">Cancelled</th>
                    <th class="border-b-2 text-center">Deleted</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $req)
                <tr class="bg-white border-b">
                    <td class="border text-center">{{ $loop->iteration }}</td>
                    <td class="border text-center">{{ $req->user->name ?? 'N/A' }}</td>
                    <td class="border text-center">{{ $req->user->email ?? 'N/A' }}</td>
                    <td class="border text-center">{{ $req->user->phone_no ?? 'N/A' }}</td>
                    <td class="border text-center">
                        {{ $req->requested_at ? \Carbon\Carbon::parse($req->requested_at)->format('d-m-y H:i:s') : '-' }}
                    </td>

                    <td class="border text-center">
                        {{ $req->deletion_scheduled_at ? \Carbon\Carbon::parse($req->deletion_scheduled_at)->format('d-m-y H:i:s') : '-' }}
                    </td>

                    <td class="border text-center">
                        {{ $req->cancelled_at ? \Carbon\Carbon::parse($req->cancelled_at)->format('d-m-y H:i:s') : '-' }}
                    </td>

                    <td class="border text-center">
                        {{ $req->deleted_at ? \Carbon\Carbon::parse($req->deleted_at)->format('d-m-y H:i:s') : '-' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-4 text-gray-500">No Deletion Requests Found</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</div>
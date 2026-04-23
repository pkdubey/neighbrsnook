<div class="preview">
    <div class="overflow-x-auto">
        <table class="table">
            <thead class="sticky-header">
                <tr class="bg-gray-200">
                    <th class="border-b-2 text-center">#</th>
                    <th class="border-b-2 text-center">User Name</th>
                    <th class="border-b-2 text-center">Email</th>
                    <th class="border-b-2 text-center">Phone</th>
                    <th class="border-b-2 text-center">Allow Days</th>
                    <th class="border-b-2 text-center">Deactivated At</th>
                    <th class="border-b-2 text-center">Reactivated At</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $req)
                <tr class="bg-white border-b">
                    <td class="border text-center">{{ $loop->iteration }}</td>
                    <td class="border text-center">{{ $req->user->name ?? 'N/A' }}</td>
                    <td class="border text-center">{{ $req->user->email ?? 'N/A' }}</td>
                    <td class="border text-center">{{ $req->user->phone_no ?? 'N/A' }}</td>
                    <td class="border text-center">{{ $req->allow_days ?? '-' }}</td>
                    <td class="border text-center">
                        {{ $req->deactivated_at ? \Carbon\Carbon::parse($req->deactivated_at)->format('d-m-y H:i:s') : '-' }}
                    </td>

                    <td class="border text-center">
                        {{ $req->reactivated_at ? \Carbon\Carbon::parse($req->reactivated_at)->format('d-m-y H:i:s') : '-' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-4 text-gray-500">No Deactivations Found</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</div>
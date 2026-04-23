<div class="preview">
    <div class="overflow-x-auto">
        <table id="userTable" class="table">
            <thead class="sticky-header">
                <tr class="bg-gray-200">
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header sticky-column">#</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">UserName</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Email</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Phone</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Neighborhood</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">City</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Status</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Verified</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Action</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">1st Step</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">2nd Step</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Device Model</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Device Platform</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Joined Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $key => $user)
                <tr class="bg-white border-b">
                    <td class="border border-gray-300 px-4 py-2 sticky-column">{{ $key + 1 }}</td>
                    <td class="border-b text-center whitespace-nowrap">{{ $user->first_name }} {{ $user->last_name }}</td>
                    <td class="border-b text-center whitespace-nowrap">{{ $user->email }}</td>
                    <td class="border-b text-center whitespace-nowrap">{{ $user->phone_no }}</td>
                    <td class="border-b text-center whitespace-nowrap">{{ $user->Neighborhood->name ?? 'No Neighbourhood Found' }}</td>
                    <td class="border-b text-center whitespace-nowrap">{{ $user->city->name ?? 'No City Found' }}</td>
                    <td class="border-b text-center whitespace-nowrap">
                        @if($user->status == 1)
                        <span class="flex items-center justify-center text-theme-9"><i data-feather="check-square" class="w-4 h-4 mr-2"></i> Active</span>
                        @else
                        <span class="flex items-center justify-center text-theme-6"><i data-feather="x-circle" class="w-4 h-4 mr-2"></i> Inactive</span>
                        @endif
                    </td>
                    <td class="border-b text-center whitespace-nowrap">
                        @if($user->verified == 1)
                        <span class="flex items-center justify-center text-theme-9"><i data-feather="check-square" class="w-4 h-4 mr-2"></i> Verified</span>
                        @else
                        <span class="flex items-center justify-center text-theme-6"><i data-feather="x-circle" class="w-4 h-4 mr-2"></i> Not Verified</span>
                        @endif
                    </td>
                    <td class="border-b text-center whitespace-nowrap">
                        <a class="flex items-center text-theme-1 mr-3" href="{{ route('admin.member_details', $user->id) }}">
                            <i data-feather="eye" class="w-4 h-4 mr-1"></i> View
                        </a>
                    </td>
                    <td class="border-b text-center whitespace-nowrap">
                        @if($user->first_step == 1)
                        <span class="flex items-center justify-center text-theme-9"><i data-feather="check-square" class="w-4 h-4 mr-2"></i> Completed</span>
                        @else
                        <span class="flex items-center justify-center text-theme-6"><i data-feather="x-circle" class="w-4 h-4 mr-2"></i> Waiting</span>
                        @endif
                    </td>
                    <td class="border-b text-center whitespace-nowrap">
                        @if($user->second_step == 1)
                        <span class="flex items-center justify-center text-theme-9"><i data-feather="check-square" class="w-4 h-4 mr-2"></i> Completed</span>
                        @else
                        <span class="flex items-center justify-center text-theme-6"><i data-feather="x-circle" class="w-4 h-4 mr-2"></i> Waiting</span>
                        @endif
                    </td>
                    <td class="border-b text-center whitespace-nowrap">{{ $user->latestDevice?->device_model ?? 'N/A' }}</td>
                    <td class="border-b text-center whitespace-nowrap">{{ $user->latestDevice?->device_platform ?? 'N/A' }}</td>
                    <td class="border-b text-center whitespace-nowrap">{{ $user->created_at->format('Y-m-d') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
    {{ $users->links() }}
</div>
</div>
<script>
    function fetchData(query = '') {
        $.ajax({
            url: "{{ route('admin.members') }}",
            data: { search: query },
            success: function(response) {
                $('#userTableContainer').html(response.html);
            }
        });
    }

    $(document).on('keyup', '#search', function () {
        let query = $(this).val();
        fetchData(query);
    });

    // Pagination via AJAX
    $(document).on('click', '.pagination a', function (e) {
        e.preventDefault();
        let url = $(this).attr('href');
        let search = $('#search').val();

        $.ajax({
            url: url,
            data: { search: search },
            success: function (response) {
                $('#userTableContainer').html(response.html);
            }
        });
    });
</script>

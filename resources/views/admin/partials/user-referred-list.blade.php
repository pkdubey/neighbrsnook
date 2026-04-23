<style>
    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10px;
    }

    th,
    td {
        padding: 5px;
        border: 1px solid #ddd;
        text-align: left;
        word-wrap: break-word;
    }
</style>

<div class="preview">
    <div class="overflow-x-auto">
        @if (session('success'))
            <p style="color: green;">{{ session('success') }}</p>
        @endif

        @if (session('error'))
            <p style="color: red;">{{ session('error') }}</p>
        @endif

        <table id="membersListTable" class="table">
            <thead>
                <tr class="text-gray-800">
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header sticky-column">#</th>
                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap sticky-header sticky-column">Referred By</th>
                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Referred Count</th>
                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap">Last Referred On</th>
                </tr>
            </thead>
            <tbody>
                @if($referrals->count() > 0)
                    @foreach ($referrals as $index => $udata)
                        <tr>
                            <td class="border-b text-center whitespace-nowrap sticky-column">
                                {{ $referrals instanceof \Illuminate\Pagination\LengthAwarePaginator ? ($referrals->currentPage() - 1) * $referrals->perPage() + $index + 1 : $index + 1 }}
                            </td>
                            
                            <!-- Referred By (Referrer) -->
                            <td class="border-b whitespace-nowrap sticky-column">
                                @if(!empty($udata['referrer_name']))
                                    <a href="{{ route('members.info.profile', $udata['referrer_id']) }}">
                                        {{ $udata['referrer_name'] }}
                                    </a>
                                @else
                                    <span class="text-gray-500">No Referrer</span>
                                @endif
                            </td>

                            <!-- Referred Count with clickable link -->
                            <td class="border-b whitespace-nowrap">
                                <button
                                    type="button"
                                    class="text-blue-600 underline hover:text-blue-800 font-semibold cursor-pointer"
                                    onclick="showReferrals({{ $udata['referrer_id'] }}, '{{ addslashes($udata['referrer_name']) }}'); return false;">
                                    Total: {{ $udata['total_referrals'] }}
                                </button>
                            </td>
                            
                            <!-- Last Referral On -->
                            <td class="border-b whitespace-nowrap">
                                @if(!empty($udata['last_referred_at']))
                                    {{ \Carbon\Carbon::parse($udata['last_referred_at'])->format('d-m-y H:i:s') }}
                                @else
                                    <span class="text-gray-500">N/A</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="4" class="border-b text-center py-4 text-gray-500">
                            No referred users found.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination Links -->
<div class="mt-4">
    @if ($referrals instanceof \Illuminate\Pagination\AbstractPaginator)
        {{ $referrals->appends(['query' => request('query')])->links() }}
    @endif
</div>

@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5 p-6">
    <h2 class="text-xl font-bold mb-4">🚨 Post Reports</h2>

    <table class="w-full text-sm border border-gray-300">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 border">#</th>
                <th class="p-2 border">Reported By</th>
                <th class="p-2 border">Module</th>
                <th class="p-2 border">Details</th>
                <th class="p-2 border">Status</th>
                <th class="p-2 border">Transaction</th>
                <th class="p-2 border">Admin Remarks</th>
                <th class="p-2 border">Approved By</th>
                <th class="p-2 border">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $index => $report)
            <tr>
                <td class="p-2 border text-center">{{ $index + 1 }}</td>
                <td class="p-2 border">{{ $report->user->name }}</td>
                <td class="p-2 border">
                    @if($report->business) Business
                    @elseif($report->post) Post
                    @elseif($report->poll) Poll
                    @elseif($report->event) Event
                    @elseif($report->product) Product
                    @elseif($report->group) Group
                    @else Unknown
                    @endif
                </td>
                <td class="p-2 border">
                    {{$report->message}}
                </td>
                <td class="p-2 border text-center">
                    @if($report->admin_status)
                    <span class="btn btn-sm btn-success">
                        <i class="bi bi-check-circle"></i> Approved
                    </span>
                    @elseif($report->admin_reject_status)
                    <span class="btn btn-sm btn-danger">
                        <i class="bi bi-x-circle"></i> Rejected
                    </span>
                    @else
                    <span class="btn btn-sm btn-warning text-dark">
                        <i class="bi bi-clock"></i> Pending
                    </span>
                    @endif
                </td>



                <td class="p-2 border">
                    @if($report->business)
                    <a href="{{ route('business.view', $report->business->id) }}">Details</a>
                    @elseif($report->poll)
                    -

                    @elseif($report->post)

                    <a href="{{ route('getpostsDetails', $report->post->id) }}">Details</a>
                    @elseif($report->event)

                    @elseif($report->product)
                    -

                    @elseif($report->group)
                    <a href="{{ route('group.view', $report->group->id) }}">Details</a>
                    @else
                    -
                    @endif
                </td>

                <td class="p-2 border">
                    {{ $report->admin_remarks ?? '—' }}
                </td>

                <td class="p-2 border">
                    {{ $report->approvedBy->username ?? '—' }}
                </td>

                <td class="p-2 border">
                    <form method="POST" action="{{ route('admin.post_reports.approve', $report->id) }}">
                        @csrf

                        <textarea name="admin_remarks"
                            class="w-full border rounded p-1 text-xs"
                            placeholder="Admin remarks (optional)">{{ old('admin_remarks', $report->admin_remarks) }}</textarea>

                        <div class="flex gap-2 mt-2 justify-center">
                            <button type="submit"
                                name="status"
                                value="1"
                                class="btn btn-sm btn-secondary">
                                ✅ Approve
                            </button>

                            <button type="submit"
                                name="status"
                                value="0"
                                class="btn btn-sm btn-secondary">
                                ❌ Reject
                            </button>

                        </div>
                    </form>
                </td>


            </tr>
            @empty
            <tr>
                <td colspan="6" class="p-4 border text-center text-gray-500">No reports found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
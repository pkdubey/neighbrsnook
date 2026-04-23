<table class="table table-report -mt-2">
    <thead>
        <tr>
            <th class="whitespace-nowrap">
                <input type="checkbox" class="form-check-input select-all">
            </th>
            <th class="whitespace-nowrap">ID</th>
            <th class="whitespace-nowrap sticky-column" style="max-width: 200px;">Business</th>
            <th class="whitespace-nowrap">Ratings</th>
            <th class="whitespace-nowrap">Rating_Count</th>
            <th class="whitespace-nowrap">Owner</th>
            <th class="whitespace-nowrap">Category</th>
            <th class="whitespace-nowrap">Neighborhood</th>
            <th class="whitespace-nowrap">Documents</th>
            <th class="whitespace-nowrap">Source</th>
            <th class="whitespace-nowrap">Submitted</th>
            <th class="whitespace-nowrap">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($businesses as $business)
            <tr class="intro-x">
                <td class="w-10">
                    <input type="checkbox" class="form-check-input business-checkbox" value="{{ $business->id }}">
                </td>
                <td class="w-10">{{ $business->id }}</td>
                <td class="sticky-column" style="max-width: 200px;">
                    <a href="{{ route('nearby.approvals.show', $business->id) }}" class="font-medium" style="display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $business->name ?? 'N/A' }}">
                        {{ $business->name ?? 'N/A' }}
                    </a>
                    @if (!empty($business->featured_image))
                        <div class="text-gray-600 text-xs mt-0.5">Has featured image</div>
                    @endif
                </td>

                <td>{{ $business->rating ?? 'N/A' }}</td>
                <td>{{ $business->total_ratings ?? 'N/A' }}</td>
                <td>
                    <div class="whitespace-nowrap">{{ $business->owner_name ?? 'N/A' }}</div>
                </td>
                <td>
                    <span class="px-2 py-1 bg-blue-100 text-blue-600 rounded-full text-xs whitespace-nowrap">
                        {{ $business->category->name ?? 'N/A' }}
                    </span>
                    @if (!empty($business->subcategory))
                        <div class="text-gray-600 text-xs mt-0.5">{{ $business->subcategory->name ?? '' }}</div>
                    @endif
                </td>
                <td>
                    <div class="whitespace-nowrap">{{ $business->neighborhood->name ?? 'N/A' }}</div>
                    @if ($business->neighborhood && $business->neighborhood->city)
                        <div class="text-gray-600 text-xs mt-0.5">{{ $business->neighborhood->city->name ?? '' }}</div>
                    @endif
                </td>
                <td>
                    @php
                        $docCount = $business->documents ? $business->documents->count() : 0;
                        $verifiedCount = $business->documents
                            ? $business->documents->where('verified', true)->count()
                            : 0;
                    @endphp
                    <span class="px-2 py-1 bg-gray-100 rounded-full text-xs">
                        {{ $docCount }} docs
                    </span>
                    @if ($verifiedCount > 0)
                        <span class="px-2 py-1 bg-green-100 text-green-600 rounded-full text-xs ml-1">
                            {{ $verifiedCount }} verified
                        </span>
                    @endif
                </td>
                <td>
                    <span class="px-2 py-1 bg-yellow-100 text-yellow-600 rounded-full text-xs">
                        {{ ucfirst($business->source) }}
                    </span>
                <td>
                    <div>{{ $business->created_at ? $business->created_at->format('d M Y') : 'N/A' }}</div>
                    <div class="text-gray-600 text-xs">
                        {{ $business->created_at ? $business->created_at->format('h:i A') : '' }}</div>
                </td>
                <td class="table-report__action">
                    <div class="flex justify-center items-center">
                        <a class="flex items-center mr-3" href="{{ route('nearby.approvals.show', $business->id) }}">
                            <i data-feather="eye" class="w-4 h-4 mr-1"></i> View
                        </a>
                        <a class="flex items-center mr-3 text-theme-1"
                            href="{{ route('nearby.businesses.edit', $business->id) }}">
                            <i data-feather="edit" class="w-4 h-4 mr-1"></i> Edit
                        </a>
                        <a class="flex items-center mr-3 text-theme-9 approve-btn" href="#"
                            data-id="{{ $business->id }}" data-name="{{ $business->name }}">
                            <i data-feather="check-circle" class="w-4 h-4 mr-1"></i> Approve
                        </a>
                        <a class="flex items-center text-theme-6 reject-btn" href="#"
                            data-id="{{ $business->id }}" data-name="{{ $business->name }}">
                            <i data-feather="x-circle" class="w-4 h-4 mr-1"></i> Reject
                        </a>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="text-center py-5 text-gray-500">
                    <i data-feather="check-circle" class="w-12 h-12 mx-auto mb-3"></i>
                    <p>No pending approvals found</p>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<!-- Individual Approve Modal -->
<div id="approve-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="font-medium text-base mr-auto">Confirm Approval</h2>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to approve <span id="approve-business-name" class="font-medium"></span>?</p>
                <p class="text-gray-600 mt-2 text-sm">This will make the business live immediately and notify the owner.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" data-dismiss="modal" class="btn btn-outline-secondary w-20 mr-1">Cancel</button>
                <form method="POST" action="" id="approve-form" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-success w-20">Approve</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Individual Reject Modal -->
<div id="reject-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="font-medium text-base mr-auto">Reject Business</h2>
            </div>
            <form method="POST" action="" id="reject-form">
                @csrf
                <div class="modal-body">
                    <p>Reject <span id="reject-business-name" class="font-medium"></span></p>
                    <div class="mt-3">
                        <label for="rejection_reason" class="form-label">Rejection Reason <span
                                class="text-danger">*</span></label>
                        <textarea class="form-control w-full" id="rejection_reason" name="rejection_reason" rows="3" required
                            placeholder="Please provide reason for rejection..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" data-dismiss="modal"
                        class="btn btn-outline-secondary w-20 mr-1">Cancel</button>
                    <button type="submit" class="btn btn-danger w-20">Reject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Individual Approve
        $('.approve-btn').on('click', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            let name = $(this).data('name');

            $('#approve-business-name').text(name);
            $('#approve-form').attr('action', '{{ url('admin/nearby/approvals') }}/' + id +
                '/approve');
            cash('#approve-modal').modal('show');
        });

        // Individual Reject
        $('.reject-btn').on('click', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            let name = $(this).data('name');

            $('#reject-business-name').text(name);
            $('#reject-form').attr('action', '{{ url('admin/nearby/approvals') }}/' + id + '/reject');
            cash('#reject-modal').modal('show');
        });
    });
</script>

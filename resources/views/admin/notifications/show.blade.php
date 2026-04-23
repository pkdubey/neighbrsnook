@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5">
    <!-- Simplified Header Section -->
    <div class="p-5 border-b border-gray-200 dark:border-dark-5">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="fw-medium fs-base me-auto">Notification Details</h2>
            <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-2"></i> Back to List
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show m-5" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show m-5" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Action Buttons -->
    <div class="p-5 border-b border-gray-200 dark:border-dark-5 bg-gray-50">
        <div class="d-flex flex-wrap gap-2">
            @if($notification->status === 'scheduled')
                <button type="button" class="btn btn-warning" onclick="sendNow({{ $notification->id }})">
                    <i class="bi bi-send me-2"></i> Send Now
                </button>
                <button type="button" class="btn btn-danger" onclick="cancelSchedule({{ $notification->id }})">
                    <i class="bi bi-x-circle me-2"></i> Cancel
                </button>
            @elseif($notification->status === 'sent' && $notification->canRepeat())
                <button type="button" class="btn btn-info" onclick="reschedule({{ $notification->id }})">
                    <i class="bi bi-clock me-2"></i> Reschedule
                </button>
            @elseif(in_array($notification->status, ['failed', 'cancelled']))
                <button type="button" class="btn btn-success" onclick="retrySend({{ $notification->id }})">
                    <i class="bi bi-arrow-repeat me-2"></i> Retry
                </button>
            @endif
        </div>
    </div>

    <!-- Main Content -->
    <div class="p-5">
        <!-- Basic Information Card - Simplified like the reference image -->
        <div class="mb-6">
            <h4 class="mb-4 fw-bold text-dark">Basic Information</h4>
            <div class="overflow-x-auto">
                <table class="table table-bordered">
                    <tbody>
                        <tr>
                            <th class="bg-gray-50 text-gray-700" style="width: 180px;">ID</th>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-semibold">{{ $notification->id }}</span>
                                    @if($notification->parent_notification_id)
                                        <span class="badge bg-info">
                                            <i class="bi bi-diagram-2 me-1"></i> Child of #{{ $notification->parent_notification_id }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 text-gray-700">Title</th>
                            <td class="fw-semibold">{{ $notification->title }}</td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 text-gray-700">Body</th>
                            <td>{{ $notification->body }}</td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 text-gray-700">Module</th>
                            <td>
                                <span class="badge bg-info">
                                    {{ App\Models\UserNotification::getModuleDisplayName($notification->module) }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 text-gray-700">Action</th>
                            <td>
                                <span class="badge bg-secondary">
                                    {{ App\Models\UserNotification::getActionDisplayName($notification->action) }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 text-gray-700">Type</th>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ ucfirst($notification->type) }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-gray-50 text-gray-700">User</th>
                            <td>
                                @if($notification->user)
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="flex-shrink-0">
                                            @if($notification->user->profile_picture)
                                                <img src="{{ $notification->user->profile_picture }}" 
                                                     alt="Profile" 
                                                     class="rounded-circle border"
                                                     style="width: 40px; height: 40px; object-fit: cover;">
                                            @else
                                                <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center"
                                                     style="width: 40px; height: 40px;">
                                                    <i class="bi bi-person text-white fs-5"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="fw-semibold">{{ $notification->user->name }}</div>
                                            <div class="text-muted small">{{ $notification->user->email }}</div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Two Column Layout for Additional Info -->
        <div class="row g-4">
            <!-- Left Column: Scheduling Info -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info bg-opacity-10 border-bottom-0 py-3">
                        <h5 class="mb-0 d-flex align-items-center">
                            <i class="bi bi-clock-fill text-info me-2"></i>
                            Scheduling Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-borderless">
                                <tbody>
                                    <tr>
                                        <th class="text-muted" style="width: 120px;">Status</th>
                                        <td>
                                            @php
                                                $statusColors = [
                                                    'pending' => 'warning',
                                                    'scheduled' => 'info',
                                                    'sent' => 'success',
                                                    'cancelled' => 'secondary',
                                                    'failed' => 'danger'
                                                ];
                                                $color = $statusColors[$notification->status] ?? 'secondary';
                                            @endphp
                                            <span class="badge bg-{{ $color }}">
                                                {{ App\Models\UserNotification::getStatusDisplayName($notification->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted">Scheduled At</th>
                                        <td>{{ optional($notification->scheduled_at)->format('Y-m-d H:i:s') ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted">Repeat Type</th>
                                        <td>{{ App\Models\UserNotification::getRepeatDisplayName($notification->repeat_type) }}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted">Send Push Immediate</th>
                                        <td>
                                            <span class="badge {{ $notification->send_push_immediate ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $notification->send_push_immediate ? 'Yes' : 'No' }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Statistics -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success bg-opacity-10 border-bottom-0 py-3">
                        <h5 class="mb-0 d-flex align-items-center">
                            <i class="bi bi-bar-chart-fill text-success me-2"></i>
                            Statistics
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                                <span>Delivered</span>
                                <span class="badge {{ $notification->delivered ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $notification->delivered ? 'Yes' : 'No' }}
                                </span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                                <span>Read</span>
                                <span class="badge {{ $notification->read_at ? 'bg-success' : 'bg-warning' }}">
                                    {{ $notification->read_at ? 'Yes' : 'No' }}
                                </span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                                <span>Clicked</span>
                                <span class="badge {{ $notification->clicked ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $notification->clicked ? 'Yes' : 'No' }}
                                </span>
                            </div>
                            <div class="list-group-item px-0 py-2 border-0">
                                <div class="small text-muted">Sent At</div>
                                <div>{{ optional($notification->sent_at ?? $notification->created_at)->format('Y-m-d H:i:s') }}</div>
                            </div>
                            <div class="list-group-item px-0 py-2 border-0">
                                <div class="small text-muted">Created At</div>
                                <div>{{ $notification->created_at->format('Y-m-d H:i:s') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Images Section -->
        @if(count($images) > 0)
        <div class="mt-6">
            <h4 class="mb-4 fw-bold text-dark">Images</h4>
            <div class="row g-3">
                @foreach($images as $index => $image)
                    @php
                        $imageUrl = is_array($image) && isset($image['url']) ? $image['url'] : (is_string($image) ? $image : '');
                    @endphp
                    @if($imageUrl)
                        <div class="col-md-3 col-sm-6">
                            <div class="card border h-100" style="cursor: pointer;"
                                 data-bs-toggle="modal" 
                                 data-bs-target="#imageModal"
                                 data-bs-image="{{ $imageUrl }}">
                                <img src="{{ $imageUrl }}" 
                                     alt="Image {{ $index + 1 }}" 
                                     class="card-img-top"
                                     style="height: 150px; object-fit: cover;">
                                <div class="card-body p-3 text-center">
                                    <small class="text-muted">Image {{ $index + 1 }}</small>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
        @endif

        <!-- Additional Data -->
        @if(count($data) > 0)
        <div class="mt-6">
            <h4 class="mb-4 fw-bold text-dark">Additional Data</h4>
            <div class="card">
                <div class="card-body">
                    <pre class="mb-0 bg-light p-3 rounded" style="max-height: 300px; overflow-y: auto; font-size: 0.875rem;">
{{ json_encode($data, JSON_PRETTY_PRINT) }}
                    </pre>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Image Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <img id="modalImage" src="" alt="Full size image" class="img-fluid w-100">
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
// Image Modal
const imageModal = document.getElementById('imageModal');
if (imageModal) {
    imageModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const imageUrl = button.getAttribute('data-bs-image');
        const modalImage = document.getElementById('modalImage');
        modalImage.src = imageUrl;
    });
}

// Action Functions (same as before)
function sendNow(notificationId) {
    if (confirm('Are you sure you want to send this notification now?')) {
        fetch(`/admin/notifications/${notificationId}/send-now`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Notification sent successfully!');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while sending the notification.');
        });
    }
}

function cancelSchedule(notificationId) {
    if (confirm('Are you sure you want to cancel this scheduled notification?')) {
        fetch(`/admin/notifications/${notificationId}/cancel`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Schedule cancelled successfully!');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while cancelling the schedule.');
        });
    }
}

function reschedule(notificationId) {
    const newTime = prompt('Enter new schedule time (YYYY-MM-DD HH:MM):');
    if (newTime) {
        fetch(`/admin/notifications/${notificationId}/reschedule`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ scheduled_at: newTime })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Notification rescheduled successfully!');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while rescheduling.');
        });
    }
}

function retrySend(notificationId) {
    if (confirm('Are you sure you want to retry sending this notification?')) {
        fetch(`/admin/notifications/${notificationId}/retry`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Notification sent successfully!');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while retrying.');
        });
    }
}
</script>

<style>
    /* Simplified styling to match reference */
    .intro-y.box {
        background: white;
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    
    table.table-bordered th {
        background-color: #f8f9fa;
        font-weight: 500;
        padding: 12px 16px;
    }
    
    table.table-bordered td {
        padding: 12px 16px;
    }
    
    .badge {
        padding: 4px 8px;
        font-size: 0.75rem;
    }
    
    .card {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        overflow: hidden;
    }
    
    .card-header {
        background-color: rgba(0,0,0,0.02);
        border-bottom: 1px solid #e5e7eb;
    }
</style>
@endsection
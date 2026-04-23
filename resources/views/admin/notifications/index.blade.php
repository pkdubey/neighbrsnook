@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3">

    <div class="flex flex-wrap items-center justify-between p-5 border-b border-gray-200 bg-gray-100 gap-3">
         <h4 class="font-bold text-2xl text-gray-800">Notification History</h4>
        
        <div class="flex items-center sm:ml-auto mt-3 sm:mt-0 gap-2">
            <!--<a href="{{ route('admin.notifications.scheduled') }}" class="btn btn-secondary">
                <i class="bi bi-clock me-1"></i> View Scheduled
            </a>-->
            <a href="{{ route('admin.notifications.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> Send New Notification
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <!-- COMPLETELY FIXED FILTER SECTION - All elements in same row -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" class="d-flex flex-nowrap align-items-stretch gap-2 overflow-hidden">
                <!-- Module Filter -->
                <div class="flex-shrink-0" style="width: 25%; min-width: 150px;">
                    <select name="module" class="form-select form-select-sm w-100 h-100">
                        <option value="">All Modules</option>
                        <option value="general" {{ request('module') == 'general' ? 'selected' : '' }}>General</option>
                        <option value="business" {{ request('module') == 'business' ? 'selected' : '' }}>Business</option>
                        <option value="events" {{ request('module') == 'events' ? 'selected' : '' }}>Events</option>
                        <option value="posts" {{ request('module') == 'posts' ? 'selected' : '' }}>Posts</option>
                        <option value="polls" {{ request('module') == 'polls' ? 'selected' : '' }}>Polls</option>
                        <option value="groups" {{ request('module') == 'groups' ? 'selected' : '' }}>Groups</option>
                        <option value="market" {{ request('module') == 'market' ? 'selected' : '' }}>Marketplace</option>
                        <option value="referral" {{ request('module') == 'referral' ? 'selected' : '' }}>Referral</option>
                        <option value="system" {{ request('module') == 'system' ? 'selected' : '' }}>System</option>
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="flex-shrink-0" style="width: 20%; min-width: 120px;">
                    <select name="status" class="form-select form-select-sm w-100 h-100">
                        <option value="">All Status</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="scheduled" {{ request('status') == 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                        <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}>Sent</option>
                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                    </select>
                </div>

                <!-- Neighborhood Filter -->
                <div class="flex-shrink-0" style="width: 25%; min-width: 150px;">
                    <select name="neighborhood_id" class="form-select form-select-sm w-100 h-100">
                        <option value="">All Neighborhoods</option>
                        @foreach ($neighborhoods as $neighborhood)
                            <option value="{{ $neighborhood->id }}" {{ request('neighborhood_id') == $neighborhood->id ? 'selected' : '' }}>
                                {{ $neighborhood->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex gap-2 flex-shrink-0" style="width: 30%; min-width: 160px;">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <a href="{{ route('admin.notifications.index') }}" class="btn btn-sm btn-outline-secondary flex-fill">
                        <i class="bi bi-x-circle me-1"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <!-- Horizontal Scroll Indicator -->
        <div class="horizontal-scroll-indicator" id="scrollIndicator">
            <div class="scroll-arrow left-arrow" onclick="scrollTable(-100)">
                <i class="bi bi-chevron-left"></i>
            </div>
            <div class="scroll-text">Scroll horizontally to see more columns →</div>
            <div class="scroll-arrow right-arrow" onclick="scrollTable(100)">
                <i class="bi bi-chevron-right"></i>
            </div>
        </div>

        <div class="table-responsive" id="notificationTable">
            <table class="table table-bordered table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 50px;">ID</th>
                        <th style="min-width: 180px;">Title</th>
                        <th style="min-width: 100px;">Module</th>
                        <th style="min-width: 120px;">Action</th>
                        <th style="min-width: 100px;">Status</th>
                        <th style="min-width: 180px;">Schedule Info</th>
                        <th style="min-width: 150px;">User</th>
                        <th style="min-width: 120px;">Neighborhood</th>
                        <th style="min-width: 80px;">Images</th>
                        <th style="min-width: 120px;">Stats</th>
                        <th style="min-width: 120px;">Sent At</th>
                        <th style="min-width: 130px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notifications as $notification)
                        <tr>
                            <td>{{ $notification->id }}</td>
                            <td>
                                <div class="fw-semibold">{{ $notification->title }}</div>
                                <small class="text-muted">{{ Str::limit($notification->body, 50) }}</small>
                            </td>
                            <td>
                                <span class="badge bg-info">
                                    {{ App\Models\UserNotification::getModuleDisplayName($notification->module) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-secondary">
                                    {{ App\Models\UserNotification::getActionDisplayName($notification->action) }}
                                </span>
                            </td>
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
                            <td>
                                @if($notification->status === 'scheduled' && $notification->scheduled_at)
                                    <div class="small">
                                        <strong>Scheduled:</strong> {{ $notification->scheduled_at->format('d-m-Y H:i') }}
                                    </div>
                                    @if($notification->repeat_type !== 'none')
                                        <div class="small text-muted">
                                            <strong>Repeat:</strong> {{ App\Models\UserNotification::getRepeatDisplayName($notification->repeat_type) }}
                                            @if($notification->repeat_sent_count > 0)
                                                <span class="ms-1">({{ $notification->repeat_sent_count }}/{{ $notification->repeat_count ?? '∞' }})</span>
                                            @endif
                                        </div>
                                    @endif
                                @elseif($notification->schedule_info)
                                    <div class="small">{{ $notification->schedule_info }}</div>
                                @else
                                    <span class="text-muted">Immediate</span>
                                @endif
                            </td>
                            <td>
                                @if($notification->user)
                                    <div>{{ $notification->user->name }}</div>
                                    <small class="text-muted">{{ $notification->user->email }}</small>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ optional($notification->neighborhood)->name ?? '-' }}</td>
                            <td>
                                @php
                                    // Handle image_url which is cast as array
                                    $images = $notification->image_url;
                                    if (is_string($images)) {
                                        $images = json_decode($images, true) ?? [];
                                    }
                                    if (!is_array($images)) {
                                        $images = [];
                                    }
                                @endphp
                                
                                @if(count($images) > 0)
                                    <div class="d-flex gap-1">
                                        @foreach(array_slice($images, 0, 2) as $image)
                                            @if(is_array($image) && isset($image['url']))
                                                <img src="{{ $image['url'] }}" alt="Image" style="width: 30px; height: 30px; object-fit: cover; border-radius: 4px;">
                                            @elseif(is_string($image))
                                                <img src="{{ $image }}" alt="Image" style="width: 30px; height: 30px; object-fit: cover; border-radius: 4px;">
                                            @endif
                                        @endforeach
                                        @if(count($images) > 2)
                                            <span class="badge bg-secondary" style="font-size: 0.7rem;">
                                                +{{ count($images) - 2 }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <div class="small">
                                    <span class="d-block {{ $notification->delivered ? 'text-success' : 'text-secondary' }}">
                                        <i class="bi bi-check-circle me-1"></i> {{ $notification->delivered ? 'Delivered' : 'Not Delivered' }}
                                    </span>
                                    @if($notification->read_at)
                                        <span class="d-block text-success">
                                            <i class="bi bi-eye me-1"></i> Read {{ $notification->read_at->diffForHumans() }}
                                        </span>
                                    @else
                                        <span class="d-block text-warning">
                                            <i class="bi bi-eye-slash me-1"></i> Unread
                                        </span>
                                    @endif
                                    @if($notification->clicked)
                                        <span class="d-block text-primary">
                                            <i class="bi bi-mouse me-1"></i> Clicked
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                {{ optional($notification->sent_at ?? $notification->created_at)->format('d-m-Y H:i') }}
                                @if($notification->status === 'scheduled' && $notification->scheduled_at)
                                    <div class="small text-muted">
                                        <strong>Created:</strong> {{ $notification->created_at->format('d-m-Y H:i') }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    @if($notification->status === 'scheduled')
                                        <button type="button" class="btn btn-outline-warning" 
                                                onclick="sendNow({{ $notification->id }})"
                                                title="Send Now">
                                            <i class="bi bi-send"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" 
                                                onclick="cancelSchedule({{ $notification->id }})"
                                                title="Cancel Schedule">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    @endif
                                    @if($notification->status === 'sent' && $notification->canRepeat())
                                        <button type="button" class="btn btn-outline-info" 
                                                onclick="reschedule({{ $notification->id }})"
                                                title="Reschedule">
                                            <i class="bi bi-clock"></i>
                                        </button>
                                    @endif
                                    @if(in_array($notification->status, ['failed', 'cancelled']))
                                        <button type="button" class="btn btn-outline-success" 
                                                onclick="retrySend({{ $notification->id }})"
                                                title="Retry Send">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                    @endif
									@if($notification->status === 'sent')
										<button type="button" class="btn btn-outline-primary" 
												onclick="sendAgain({{ $notification->id }})"
												title="Send Again to Same User">
											<i class="bi bi-arrow-repeat"></i>
										</button>
									@endif
                                    <button type="button" class="btn btn-outline-info" 
                                            onclick="viewDetails({{ $notification->id }})"
                                            title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center py-4">
                                <div class="text-muted">
                                    <i class="bi bi-bell-slash display-4"></i>
                                    <p class="mt-2">No notifications found</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer">
            {{ $notifications->links() }}
        </div>
    </div>

</div>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<!-- JavaScript for Actions -->
<script>
// Table horizontal scrolling
function scrollTable(amount) {
    const tableContainer = document.getElementById('notificationTable');
    tableContainer.scrollLeft += amount;
    updateScrollIndicator();
}

function updateScrollIndicator() {
    const tableContainer = document.getElementById('notificationTable');
    const indicator = document.getElementById('scrollIndicator');
    const leftArrow = indicator.querySelector('.left-arrow');
    const rightArrow = indicator.querySelector('.right-arrow');
    
    // Show/hide arrows based on scroll position
    if (tableContainer.scrollLeft <= 10) {
        leftArrow.style.opacity = '0.5';
        leftArrow.style.cursor = 'not-allowed';
    } else {
        leftArrow.style.opacity = '1';
        leftArrow.style.cursor = 'pointer';
    }
    
    if (tableContainer.scrollLeft + tableContainer.clientWidth >= tableContainer.scrollWidth - 10) {
        rightArrow.style.opacity = '0.5';
        rightArrow.style.cursor = 'not-allowed';
    } else {
        rightArrow.style.opacity = '1';
        rightArrow.style.cursor = 'pointer';
    }
}

// Initialize scroll indicator on load
document.addEventListener('DOMContentLoaded', function() {
    const tableContainer = document.getElementById('notificationTable');
    updateScrollIndicator();
    
    // Update indicator on scroll
    tableContainer.addEventListener('scroll', updateScrollIndicator);
    
    // Auto-hide indicator after 5 seconds
    setTimeout(() => {
        const indicator = document.getElementById('scrollIndicator');
        indicator.style.opacity = '0.7';
    }, 5000);
});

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
                'X-CSRF-TOKEN': '{{ csrf_token() }}', // Changed this line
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

function viewDetails(notificationId) {
    window.location.href = `/admin/notifications/${notificationId}`;
}

function sendAgain(notificationId) {
    if (confirm('Are you sure you want to send this notification again to the same user?')) {
        // Show loading indicator
        const btn = event.target.closest('.btn');
        const originalHTML = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Sending...';
        btn.disabled = true;
        
        // Get CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
        
        // Create form data instead of JSON to avoid preflight issues
        const formData = new FormData();
        formData.append('_token', csrfToken);
        formData.append('_method', 'POST');
        
        console.log('Sending request to:', `/admin/notifications/${notificationId}/send-again`);
        
        fetch(`/admin/notifications/${notificationId}/send-again`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: formData
        })
        .then(response => {
            console.log('Response status:', response.status);
            return response.json().then(data => {
                return { ok: response.ok, data };
            }).catch(() => {
                return { ok: response.ok, data: null };
            });
        })
        .then(result => {
            console.log('Result:', result);
            
            if (result.ok && result.data && result.data.success) {
                // Show success message with auto-dismiss
                showAlert('Notification sent again successfully!', 'success');
                
                // Optional: Reload page after short delay
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else if (result.data && result.data.message) {
                showAlert('Error: ' + result.data.message, 'error');
            } else {
                showAlert('Unknown error occurred. Please check console.', 'error');
            }
            
            // Restore button
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        })
        .catch(error => {
            console.error('Fetch error:', error);
            showAlert('Network error: ' + error.message, 'error');
            
            // Restore button
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        });
    }
}

// Helper function to show alerts
function showAlert(message, type = 'success') {
    // Create alert element
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Add to body
    document.body.appendChild(alertDiv);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
}
</script>

<style>
    /* Force ALL elements to stay in one line */
    .card-body form {
        display: flex !important;
        flex-wrap: nowrap !important;
        overflow-x: auto !important;
        white-space: nowrap !important;
        gap: 8px !important;
        padding-bottom: 5px !important;
        scrollbar-width: thin !important;
    }
    
    /* Ensure child elements don't wrap */
    .card-body form > * {
        flex-shrink: 0 !important;
        white-space: nowrap !important;
    }
    
    /* Horizontal Scroll Indicator */
    .horizontal-scroll-indicator {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: linear-gradient(90deg, #f8f9fa, #e9ecef, #f8f9fa);
        padding: 8px 12px;
        border-bottom: 1px solid #dee2e6;
        font-size: 0.85rem;
        color: #6c757d;
        transition: opacity 0.3s;
    }
    
    .scroll-arrow {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .scroll-arrow:hover {
        background: #f8f9fa;
        border-color: #adb5bd;
    }
    
    .scroll-arrow i {
        font-size: 1rem;
    }
    
    .scroll-text {
        flex-grow: 1;
        text-align: center;
        font-weight: 500;
    }
    
    /* Table responsive with horizontal scroll */
    #notificationTable {
        overflow-x: auto;
        max-height: 70vh;
        position: relative;
        scroll-behavior: smooth;
    }
    
    #notificationTable::-webkit-scrollbar {
        height: 8px;
    }
    
    #notificationTable::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 4px;
    }
    
    #notificationTable::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 4px;
    }
    
    #notificationTable::-webkit-scrollbar-thumb:hover {
        background: #555;
    }
    
    /* Custom scrollbar for better UX */
    .card-body form::-webkit-scrollbar {
        height: 4px !important;
    }
    
    .card-body form::-webkit-scrollbar-track {
        background: #f1f1f1 !important;
        border-radius: 2px !important;
    }
    
    .card-body form::-webkit-scrollbar-thumb {
        background: #888 !important;
        border-radius: 2px !important;
    }
    
    .card-body form::-webkit-scrollbar-thumb:hover {
        background: #555 !important;
    }
    
    /* Fixed column widths for better scrolling */
    #notificationTable table {
        min-width: 1400px; /* Minimum width to accommodate all columns */
        width: 100%;
        table-layout: auto;
    }
    
    #notificationTable th,
    #notificationTable td {
        vertical-align: middle;
        white-space: nowrap;
    }
    
    /* Make some columns more compact */
    #notificationTable td:first-child,
    #notificationTable th:first-child {
        position: sticky;
        left: 0;
        background: #fff;
        z-index: 10;
        border-right: 2px solid #dee2e6;
    }
    
    #notificationTable td:nth-child(2),
    #notificationTable th:nth-child(2) {
        position: sticky;
        left: 50px; /* Adjust based on first column width */
        background: #fff;
        z-index: 9;
        border-right: 2px solid #dee2e6;
    }
    
    /* Remove any responsive breakpoints that cause wrapping */
    @media (max-width: 768px) {
        .card-body form {
            min-width: 100% !important;
        }
        
        .card-body form > div {
            width: auto !important;
            min-width: 120px !important;
        }
        
        /* Make buttons more compact on mobile */
        .card-body form .btn {
            padding-left: 10px !important;
            padding-right: 10px !important;
            font-size: 0.85rem !important;
        }
        
        /* Adjust horizontal scroll indicator for mobile */
        .horizontal-scroll-indicator {
            padding: 6px 8px;
            font-size: 0.75rem;
        }
        
        .scroll-text {
            padding: 0 5px;
        }
        
        .scroll-arrow {
            width: 25px;
            height: 25px;
        }
        
        .scroll-arrow i {
            font-size: 0.85rem;
        }
    }
    
    /* Extra small devices */
    @media (max-width: 480px) {
        .card-body form > div {
            min-width: 110px !important;
        }
        
        /* Hide icons on very small screens */
        .card-body form .btn i {
            margin-right: 0 !important;
        }
        
        .card-body form .btn span:not(.bi) {
            display: none !important;
        }
        
        .card-body form .btn {
            padding: 5px 8px !important;
            min-width: 50px !important;
        }
        
        /* Adjust table for mobile */
        .table-responsive {
            font-size: 0.85rem;
        }
        
        .btn-group .btn {
            padding: 2px 5px;
            font-size: 0.8rem;
        }
        
        /* Make horizontal scroll indicator even more compact */
        .horizontal-scroll-indicator {
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
        }
        
        .scroll-text {
            order: -1;
            width: 100%;
            text-align: center;
            margin-bottom: 5px;
        }
    }
	
	/* Loading spinner */
	.spinner-border {
		display: inline-block;
		width: 1rem;
		height: 1rem;
		vertical-align: text-bottom;
		border: 0.15em solid currentColor;
		border-right-color: transparent;
		border-radius: 50%;
		animation: spinner-border .75s linear infinite;
	}

	@keyframes spinner-border {
		to { transform: rotate(360deg); }
	}

	/* Alert positioning */
	.alert.position-fixed {
		box-shadow: 0 4px 12px rgba(0,0,0,0.15);
	}
</style>
@endsection
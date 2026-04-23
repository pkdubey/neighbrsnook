@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
                    <h3 class="font-bold text-2xl text-gray-800">Send Push/InApp Notification to Verified Users</h3>
                </div>
                <div class="card-body p-4 p-md-5">
					<form action="{{ route('admin.notifications.send') }}" method="POST" id="notificationForm" enctype="multipart/form-data" onsubmit="return handleFormSubmit()">
						@csrf
						
						<!-- Target Type Selection -->
						<div class="form-group mb-4">
							<label for="target_type" class="font-weight-bold">Target Users *</label>
							<select class="form-control" id="target_type" name="target_type" required>
								<option value="">Select target type</option>
								<option value="all_users">All Verified Users</option>
								<option value="specific_users">Specific Users</option>
								<option value="by_neighborhood">By Neighborhood</option>
								<option value="by_city">By City</option>
							</select>
						</div>
						
						<!-- Specific Users Section -->
						<div class="form-group mb-4" id="specificUsersSection" style="display: none;">
							<label for="user_ids" class="font-weight-bold">Select Specific Users *</label>
							<select class="form-control select2" id="user_ids" name="user_ids[]" multiple style="width: 100%;">
								@foreach($users as $user)
									<option value="{{ $user->id }}">
										{{ $user->name }} ({{ $user->email }})
										@if($user->neighborhood_id) - Neighborhood ID: {{ $user->neighborhood_id }} @endif
									</option>
								@endforeach
							</select>
							<small class="text-muted">Select one or more verified users</small>
						</div>
						
						<!-- Neighborhood Section -->
						<div class="form-group mb-4" id="neighborhoodSection" style="display: none;">
							<label for="neighborhood_ids" class="font-weight-bold">Select Neighborhoods *</label>
							<select class="form-control select2" id="neighborhood_ids" name="neighborhood_ids[]" multiple style="width: 100%;">
								@foreach($neighborhoods as $neighborhood)
									@php
										$userCount = \App\Models\User::where('neighborhood_id', $neighborhood->id)
											->where('verified', 1)
											->where('status', 1)
											->whereNotNull('firebase_token')
											->where('firebase_token', '!=', '')
											->where('firebase_token', '!=', 'null')
											->count();
									@endphp
									<option value="{{ $neighborhood->id }}" data-users="{{ $userCount }}">
										{{ $neighborhood->name }} 
										@if($neighborhood->city) ({{ $neighborhood->city->name }}) @endif
										- Users: {{ $userCount }}
									</option>
								@endforeach
							</select>
							<small class="text-muted">All verified users in selected neighborhoods will receive notification</small>
						</div>

						<!-- City Section -->
						<div class="form-group mb-4" id="citySection" style="display: none;">
							<label for="city_ids" class="font-weight-bold">Select Cities *</label>
							<select class="form-control select2" id="city_ids" name="city_ids[]" multiple style="width: 100%;">
								@foreach($cities as $city)
									@php
										$userCount = \App\Models\User::where('city_id', $city->id)
											->where('verified', 1)
											->where('status', 1)
											->whereNotNull('firebase_token')
											->where('firebase_token', '!=', '')
											->where('firebase_token', '!=', 'null')
											->count();
									@endphp
									<option value="{{ $city->id }}" data-users="{{ $userCount }}">
										{{ $city->name }} 
										@if($city->state) ({{ $city->state->name }}) @endif
										- Users: {{ $userCount }}
									</option>
								@endforeach
							</select>
							<small class="text-muted">All verified users in selected cities will receive notification</small>
						</div>

						<!-- Include Nearby Neighborhoods Checkbox -->
						<div class="form-group mb-4" id="nearbyNeighborhoodSection" style="display: none;">
							<div class="form-check">
								<input type="checkbox" class="form-check-input" id="include_nearby_neighborhoods" 
									   name="include_nearby_neighborhoods" value="1">
								<label class="form-check-label font-weight-bold" for="include_nearby_neighborhoods">
									Also send to nearby neighborhoods
								</label>
								<small class="text-muted d-block">
									When checked, users in nearby neighborhoods will also receive this notification.
									Each user will receive only one notification even if they belong to multiple targeted areas.
								</small>
							</div>
						</div>
						
						<!-- Notification Action Selection -->
						<div class="form-group mb-4">
							<label for="notification_action" class="font-weight-bold">Notification Action *</label>
							<select class="form-control" id="notification_action" name="notification_action" required>
								<option value="">Select Notification Action</option>
								
								<!-- Posts Module -->
								<optgroup label="📝 Posts Module">
									<option value="post_create">Post Creation</option>
									<option value="post_list">New Posts List</option>
								</optgroup>
								
								<!-- Events Module -->
								<optgroup label="🎉 Events Module">
									<option value="event_create">Event Creation</option>
									<option value="event_list">Upcoming Events</option>
								</optgroup>
								
								<!-- Groups Module -->
								<optgroup label="👥 Groups Module">
									<option value="group_create">Group Creation</option>
									<option value="group_list">Groups Nearby</option>
								</optgroup>
								
								<!-- Polls Module -->
								<optgroup label="📊 Polls Module">
									<option value="poll_create">Poll Creation</option>
									<option value="poll_list">Active Polls</option>
								</optgroup>
								
								<!-- Business Module -->
								<optgroup label="🏢 Business Module">
									<option value="business_create">Business Creation</option>
									<option value="business_list">Business Listing</option>
								</optgroup>
								
								<!-- Marketplace Module -->
								<optgroup label="🛍️ Marketplace Module">
									<option value="market_create">Items for Sale</option>
									<option value="market_list">Item Listing</option>
								</optgroup>
								
								<!-- Referral System -->
								<optgroup label="🤝 Referral System">
									<option value="referral">Refer a Friend</option>
									<option value="referral_success">Referral Successful</option>
								</optgroup>
								
								<!-- System Notifications -->
								<optgroup label="🔔 System Notifications">
									<option value="feature_announcement">Feature Announcement</option>
									<option value="update_announcement">Update Announcement</option>
									<option value="weekly_digest">Weekly Digest</option>
									<option value="feature_discovery">Feature Discovery</option>
								</optgroup>
							</select>
						</div>
						
						<!-- Module Selection (Optional) -->
						<div class="form-group mb-4">
							<label for="module" class="font-weight-bold">Module (Auto-detected from action) *</label>
							<select class="form-control" id="module" name="module">
								<option value="">Auto-detect from action</option>
								<option value="Posts">Posts</option>
								<option value="Events">Events</option>
								<option value="Groups">Groups</option>
								<option value="polls">Polls</option>
								<option value="Business">Business</option>
								<option value="Market">Marketplace</option>
								<option value="Referral">Referral</option>
								<option value="System">System</option>
								<option value="General">General</option>
								<option value="Update">Update APP</option>
							</select>
						</div>
						
						<!-- Notification Details -->
						<div class="form-group mb-4">
							<label for="title" class="font-weight-bold">Title *</label>
							<input type="text" class="form-control" id="title" name="title" required 
								   placeholder="Enter notification title" maxlength="255">
						</div>
						
						<div class="form-group mb-4">
							<label for="body" class="font-weight-bold">Message *</label>
							<textarea class="form-control" id="body" name="body" rows="4" required 
									  placeholder="Enter notification message"></textarea>
						</div>
						
						<!-- Image Upload Section -->
						<div class="form-group mb-4">
							<label for="images" class="font-weight-bold">Notification Images (Optional)</label>
							<div class="custom-file">
								<input type="file" class="custom-file-input" id="images" name="images[]" 
									   multiple accept="image/*" onchange="previewImages()">
								<label class="custom-file-label" for="images" id="imagesLabel">
									Choose one or multiple images (JPEG, PNG, JPG, GIF, WEBP - Max 5MB each)
								</label>
							</div>
							<small class="text-muted d-block mt-2">You can select multiple images. They will be displayed in notifications.</small>
							
							<!-- Image Preview -->
							<div id="imagePreview" class="mt-4" style="display: none;">
								<h6 class="font-weight-bold">Selected Images Preview:</h6>
								<div class="row mt-3" id="previewContainer"></div>
							</div>
						</div>
						
						<!-- Notification Type (Hidden, auto-detected) -->
						<input type="hidden" id="type" name="type" value="module">
						
						<div class="form-check mb-4">
							<input type="checkbox" class="form-check-input" id="send_push" name="send_push" value="1" checked>
							<label class="form-check-label font-weight-bold" for="send_push">Send push notification immediately</label>
						</div>
						
						<!-- User Count Preview -->
						<div class="alert alert-info mb-4" id="userCountPreview" style="display: none;">
							<strong>Estimated recipients:</strong> <span id="recipientCount" class="badge badge-primary ml-2">0</span> verified user(s)
						</div>
						
						<!-- Scheduling Section -->
						<div class="card mb-4">
							<div class="card-header bg-light">
								<h5 class="mb-0">Scheduling Options</h5>
							</div>
							<div class="card-body">
								<!-- Send Type Selection -->
								<div class="form-group mb-4">
									<label for="send_type" class="font-weight-bold">Send Type *</label>
									<select class="form-control" id="send_type" name="send_type" required>
										<option value="immediate" selected>Send Immediately</option>
										<option value="scheduled">Schedule for Later</option>
									</select>
								</div>

								<!-- Schedule Date & Time (Hidden by default) -->
								<div class="form-group mb-4" id="scheduleDateTimeSection" style="display: none;">
									<label for="scheduled_at" class="font-weight-bold">Schedule Date & Time *</label>
									<input type="datetime-local" class="form-control" id="scheduled_at" name="scheduled_at" 
										   min="{{ now()->format('Y-m-d\TH:i') }}">
									<small class="text-muted">Select date and time to send notification</small>
								</div>

								<!-- Repeat Options -->
								<div class="form-group mb-4" id="repeatOptionsSection" style="display: none;">
									<label for="repeat_type" class="font-weight-bold">Repeat Notification</label>
									<select class="form-control" id="repeat_type" name="repeat_type">
										<option value="none" selected>Don't Repeat</option>
										<option value="daily">Daily</option>
										<option value="weekly">Weekly</option>
										<option value="monthly">Monthly</option>
										<option value="custom">Custom Interval</option>
									</select>
								</div>

								<!-- Custom Interval Options -->
								<div class="form-group mb-4" id="customIntervalSection" style="display: none;">
									<div class="row">
										<div class="col-md-6">
											<label for="repeat_interval" class="font-weight-bold">Repeat Every (Days)</label>
											<input type="number" class="form-control" id="repeat_interval" name="repeat_interval" 
												   min="1" max="365" value="1">
										</div>
										<div class="col-md-6">
											<label for="repeat_count" class="font-weight-bold">Number of Times to Repeat</label>
											<input type="number" class="form-control" id="repeat_count" name="repeat_count" 
												   min="1" max="100" placeholder="Leave empty for unlimited">
										</div>
									</div>
								</div>

								<!-- Repeat Days Selection -->
								<div class="form-group mb-4" id="repeatDaysSection" style="display: none;">
									<label class="font-weight-bold">Repeat on Days</label>
									<div class="form-check form-check-inline">
										<input class="form-check-input day-checkbox" type="checkbox" id="day_monday" name="repeat_days[]" value="monday">
										<label class="form-check-label" for="day_monday">Monday</label>
									</div>
									<div class="form-check form-check-inline">
										<input class="form-check-input day-checkbox" type="checkbox" id="day_tuesday" name="repeat_days[]" value="tuesday">
										<label class="form-check-label" for="day_tuesday">Tuesday</label>
									</div>
									<div class="form-check form-check-inline">
										<input class="form-check-input day-checkbox" type="checkbox" id="day_wednesday" name="repeat_days[]" value="wednesday">
										<label class="form-check-label" for="day_wednesday">Wednesday</label>
									</div>
									<div class="form-check form-check-inline">
										<input class="form-check-input day-checkbox" type="checkbox" id="day_thursday" name="repeat_days[]" value="thursday">
										<label class="form-check-label" for="day_thursday">Thursday</label>
									</div>
									<div class="form-check form-check-inline">
										<input class="form-check-input day-checkbox" type="checkbox" id="day_friday" name="repeat_days[]" value="friday">
										<label class="form-check-label" for="day_friday">Friday</label>
									</div>
									<div class="form-check form-check-inline">
										<input class="form-check-input day-checkbox" type="checkbox" id="day_saturday" name="repeat_days[]" value="saturday">
										<label class="form-check-label" for="day_saturday">Saturday</label>
									</div>
									<div class="form-check form-check-inline">
										<input class="form-check-input day-checkbox" type="checkbox" id="day_sunday" name="repeat_days[]" value="sunday">
										<label class="form-check-label" for="day_sunday">Sunday</label>
									</div>
								</div>

								<!-- Repeat Until Date -->
								<div class="form-group mb-4" id="repeatUntilSection" style="display: none;">
									<label for="repeat_until" class="font-weight-bold">Repeat Until Date</label>
									<input type="date" class="form-control" id="repeat_until" name="repeat_until" 
										   min="{{ now()->format('Y-m-d') }}">
									<small class="text-muted">Leave empty to repeat indefinitely</small>
								</div>
							</div>
						</div>
						
						<div class="d-flex flex-column flex-md-row gap-3 mt-4">
							<button type="submit" class="btn btn-primary btn-lg flex-fill" id="submitBtn">
								<i class="fas fa-paper-plane mr-2"></i> Send Notification
							</button>
							
							<a href="{{ route('admin.notifications.verified-reminder') }}" 
							   class="btn btn-info btn-lg flex-fill" 
							   onclick="return confirm('Send feature reminder to ALL verified users?')">
								<i class="fas fa-bell mr-2"></i> Send Feature Reminder to All Verified Users
							</a>
						</div>
					</form>
				</div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .image-preview-item {
        position: relative;
        margin-bottom: 10px;
    }
    .image-preview-item img {
        max-width: 100%;
        height: 100px;
        object-fit: cover;
        border-radius: 5px;
        border: 1px solid #ddd;
    }
    .remove-image {
        position: absolute;
        top: 5px;
        right: 5px;
        background: rgba(255,0,0,0.7);
        color: white;
        border: none;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        font-size: 12px;
        line-height: 1;
        cursor: pointer;
    }
    .custom-file-label::after {
        content: "Browse";
    }
	.datetime-preview {
        background-color: #f8f9fa;
        padding: 10px;
        border-radius: 5px;
        margin-top: 5px;
    }
    
    .repeat-summary {
        background-color: #e8f4fd;
        padding: 10px;
        border-radius: 5px;
        margin-top: 10px;
    }
    
    .status-badge {
        padding: 3px 8px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .status-scheduled { background-color: #fff3cd; color: #856404; }
    .status-sent { background-color: #d4edda; color: #155724; }
    .status-cancelled { background-color: #f8d7da; color: #721c24; }
</style>
@endpush

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    // Global flag to prevent multiple submissions
    let isSubmitting = false;
    
    function handleFormSubmit() {
        if (isSubmitting) {
            alert('Form is already submitting, please wait...');
            return false;
        }
        
        // Disable the submit button
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        }
        
        isSubmitting = true;
        
        // Auto-reset after 30 seconds in case submission fails
        setTimeout(() => {
            isSubmitting = false;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i> Send Notification';
            }
        }, 30000);
        
        return true;
    }

    $(document).ready(function() {
        // Initialize Select2
        $('.select2').select2({
            placeholder: 'Select...',
            allowClear: true
        });
        
        // Handle target type change
        $('#target_type').change(function() {
            var targetType = $(this).val();
            
            // Hide all sections first
            $('#specificUsersSection, #neighborhoodSection, #citySection, #nearbyNeighborhoodSection').hide();
            $('#user_ids, #neighborhood_ids, #city_ids').prop('required', false);
            
            // Show relevant section based on selection
            if (targetType === 'specific_users') {
                $('#specificUsersSection').show();
                $('#user_ids').prop('required', true);
                updateUserCount();
            } else if (targetType === 'by_neighborhood') {
                $('#neighborhoodSection').show();
                $('#nearbyNeighborhoodSection').show();
                $('#neighborhood_ids').prop('required', true);
                updateUserCount();
            } else if (targetType === 'by_city') {
                $('#citySection').show();
                $('#nearbyNeighborhoodSection').show();
                $('#city_ids').prop('required', true);
                updateUserCount();
            } else if (targetType === 'all_users') {
                updateUserCount();
            } else {
                $('#userCountPreview').hide();
            }
        });
        
        // Handle notification action change
        $('#notification_action').change(function() {
            var action = $(this).val();
            var moduleSelect = $('#module');
            
            // Auto-detect module from action
            var detectedModule = getModuleFromAction(action);
            if (detectedModule) {
                moduleSelect.val(detectedModule);
                
                // NEW: Show alert when Update APP module is selected
                if (detectedModule === 'Update') {
                    alert('Update APP module selected. Users will receive notification to update their app.');
                }
            }
            
            // Auto-detect type from action
            var detectedType = getTypeFromAction(action);
            $('#type').val(detectedType);
        });
        
        // Update user count when selections change - use 'on' instead of 'change'
        $('#user_ids').on('change', function() {
            updateUserCount();
        });
        
        $('#neighborhood_ids').on('change', function() {
            updateUserCount();
        });
        
        $('#city_ids').on('change', function() {
            updateUserCount();
        });
        
        $('#include_nearby_neighborhoods').on('change', function() {
            updateUserCount();
        });
        
        // Update file input label
        $('#images').on('change', function() {
            var files = $(this)[0].files;
            var fileNames = [];
            for (var i = 0; i < files.length; i++) {
                fileNames.push(files[i].name);
            }
            if (fileNames.length > 0) {
                $('#imagesLabel').text(fileNames.join(', '));
            } else {
                $('#imagesLabel').text('Choose one or multiple images (JPEG, PNG, JPG, GIF, WEBP - Max 5MB each)');
            }
        });
        
        // Function to update user count preview
        function updateUserCount() {
            var targetType = $('#target_type').val();
            var count = 0;
            var includeNearby = $('#include_nearby_neighborhoods').is(':checked') ? 1 : 0;
            
            if (targetType === 'all_users') {
                $.get('{{ route("admin.notifications.stats") }}', function(data) {
                    if(data.stats && data.stats.users_with_token) {
                        $('#recipientCount').text(data.stats.users_with_token);
                        $('#userCountPreview').show();
                    }
                }).fail(function(xhr, status, error) {
                    if (xhr.status === 403) {
                        alert('Session expired. Please refresh the page and login again.');
                        window.location.reload();
                    }
                    $('#userCountPreview').hide();
                });
            } else if (targetType === 'specific_users') {
                count = $('#user_ids').val() ? $('#user_ids').val().length : 0;
                $('#recipientCount').text(count);
                $('#userCountPreview').show();
            } else if (targetType === 'by_neighborhood') {
                var selectedNeighborhoods = $('#neighborhood_ids').val();
                if (selectedNeighborhoods && selectedNeighborhoods.length > 0) {
                    $('#recipientCount').text('...');
                    $('#userCountPreview').show();
                    
                    $.ajax({
                        url: '{{ route("admin.notifications.count-users") }}',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            _token: '{{ csrf_token() }}',
                            neighborhood_ids: selectedNeighborhoods,
                            target_type: 'neighborhood',
                            include_nearby: includeNearby
                        },
                        success: function(data) {
                            console.log('Neighborhood count response:', data);
                            $('#recipientCount').text(data.count || 0);
                            $('#userCountPreview').show();
                        },
                        error: function(xhr, status, error) {
                            console.error('Error counting users:', xhr.responseText);
                            if (xhr.status === 403) {
                                alert('Your session has expired. Please refresh the page and login again.');
                                window.location.reload();
                            } else {
                                $('#recipientCount').text(0);
                                $('#userCountPreview').show();
                            }
                        }
                    });
                } else {
                    $('#recipientCount').text(0);
                    $('#userCountPreview').show();
                }
            } else if (targetType === 'by_city') {
                var selectedCities = $('#city_ids').val();
                if (selectedCities && selectedCities.length > 0) {
                    $('#recipientCount').text('...');
                    $('#userCountPreview').show();
                    
                    $.ajax({
                        url: '{{ route("admin.notifications.count-users") }}',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            _token: '{{ csrf_token() }}',
                            city_ids: selectedCities,
                            target_type: 'city',
                            include_nearby: includeNearby
                        },
                        success: function(data) {
                            console.log('City count response:', data);
                            $('#recipientCount').text(data.count || 0);
                            $('#userCountPreview').show();
                        },
                        error: function(xhr, status, error) {
                            console.error('Error counting users:', xhr.responseText);
                            if (xhr.status === 403) {
                                alert('Your session has expired. Please refresh the page and login again.');
                                window.location.reload();
                            } else {
                                $('#recipientCount').text(0);
                                $('#userCountPreview').show();
                            }
                        }
                    });
                } else {
                    $('#recipientCount').text(0);
                    $('#userCountPreview').show();
                }
            } else {
                $('#userCountPreview').hide();
            }
        }
        
        // Get module from action
        function getModuleFromAction(action) {
            var moduleMap = {
                // Posts
                'post_create': 'Posts',
                'post_list': 'Posts',
                
                // Events
                'event_create': 'Events',
                'event_list': 'Events',
                
                // Groups
                'group_create': 'Groups',
                'group_list': 'Groups',
                
                // Polls
                'poll_create': 'polls',
                'poll_list': 'polls',
                
                // Business
                'business_create': 'Business',
                'business_list': 'Business',
                
                // Marketplace
                'market_create': 'Market',
                'market_list': 'Market',
                
                // Referral
                'referral': 'Referral',
                'referral_success': 'Referral',
                
                // System
                'feature_announcement': 'System',
                'update_announcement': 'Update',  // This will select Update APP
                'weekly_digest': 'System',
                'feature_discovery': 'System',
            };
            
            return moduleMap[action] || 'General';
        }
        
        // Get type from action
        function getTypeFromAction(action) {
            var systemActions = [
                'feature_announcement',
                'weekly_digest',
                'feature_discovery',
                'update_announcement',  // Added update_announcement to system actions
            ];
            
            if (systemActions.includes(action)) {
                return 'system';
            }
            
            if (action === 'referral' || action === 'referral_success') {
                return 'feature';
            }
            
            return 'module';
        }
        
        // Form submission validation
        $('#notificationForm').submit(function(e) {
            var targetType = $('#target_type').val();
            var notificationAction = $('#notification_action').val();
            
            if (!targetType) {
                e.preventDefault();
                alert('Please select target type');
                return false;
            }
            
            if (!notificationAction) {
                e.preventDefault();
                alert('Please select notification action');
                return false;
            }
            
            if (targetType === 'specific_users' && (!$('#user_ids').val() || $('#user_ids').val().length === 0)) {
                e.preventDefault();
                alert('Please select at least one user');
                return false;
            }
            
            if (targetType === 'by_neighborhood' && (!$('#neighborhood_ids').val() || $('#neighborhood_ids').val().length === 0)) {
                e.preventDefault();
                alert('Please select at least one neighborhood');
                return false;
            }
            
            if (targetType === 'by_city' && (!$('#city_ids').val() || $('#city_ids').val().length === 0)) {
                e.preventDefault();
                alert('Please select at least one city');
                return false;
            }
            
            // Validate file size (client-side)
            var files = $('#images')[0].files;
            var maxSize = 5 * 1024 * 1024; // 5MB in bytes
            
            for (var i = 0; i < files.length; i++) {
                if (files[i].size > maxSize) {
                    e.preventDefault();
                    alert('File "' + files[i].name + '" exceeds 5MB limit. Please choose smaller files.');
                    return false;
                }
            }
        });
    });
    
    // Image preview function
    function previewImages() {
        var preview = document.getElementById('previewContainer');
        var files = document.getElementById('images').files;
        
        preview.innerHTML = '';
        
        if (files.length > 0) {
            document.getElementById('imagePreview').style.display = 'block';
            
            for (var i = 0; i < files.length; i++) {
                var file = files[i];
                var reader = new FileReader();
                
                reader.onload = (function(file) {
                    return function(e) {
                        var col = document.createElement('div');
                        col.className = 'col-md-3 col-sm-4 col-6 image-preview-item';
                        
                        var img = document.createElement('img');
                        img.src = e.target.result;
                        img.alt = file.name;
                        
                        var removeBtn = document.createElement('button');
                        removeBtn.type = 'button';
                        removeBtn.className = 'remove-image';
                        removeBtn.innerHTML = '×';
                        removeBtn.onclick = function() {
                            removeImagePreview(col, file.name);
                        };
                        
                        var fileName = document.createElement('div');
                        fileName.className = 'small text-muted mt-1 text-truncate';
                        fileName.title = file.name;
                        fileName.textContent = file.name;
                        
                        col.appendChild(img);
                        col.appendChild(removeBtn);
                        col.appendChild(fileName);
                        preview.appendChild(col);
                    };
                })(file);
                
                reader.readAsDataURL(file);
            }
        } else {
            document.getElementById('imagePreview').style.display = 'none';
        }
    }
    
    // Remove image from preview
    function removeImagePreview(element, fileName) {
        // Remove from preview
        element.remove();
        
        // Remove from file input (create new FileList)
        var input = document.getElementById('images');
        var files = Array.from(input.files);
        var index = files.findIndex(f => f.name === fileName);
        
        if (index !== -1) {
            files.splice(index, 1);
            
            // Create new DataTransfer and set files
            var dataTransfer = new DataTransfer();
            files.forEach(file => dataTransfer.items.add(file));
            input.files = dataTransfer.files;
            
            // Update label
            var fileNames = files.map(f => f.name);
            document.getElementById('imagesLabel').textContent = 
                fileNames.length > 0 ? fileNames.join(', ') : 
                'Choose one or multiple images (JPEG, PNG, JPG, GIF, WEBP - Max 5MB each)';
            
            // Hide preview if no images left
            if (files.length === 0) {
                document.getElementById('imagePreview').style.display = 'none';
            }
        }
    }
    
    // Handle send type change
    $('#send_type').change(function() {
        var sendType = $(this).val();
        
        if (sendType === 'scheduled') {
            $('#scheduleDateTimeSection').show();
            $('#repeatOptionsSection').show();
            $('#scheduled_at').prop('required', true);
        } else {
            $('#scheduleDateTimeSection').hide();
            $('#repeatOptionsSection').hide();
            $('#customIntervalSection').hide();
            $('#repeatDaysSection').hide();
            $('#repeatUntilSection').hide();
            $('#scheduled_at').prop('required', false);
        }
    });

    // Handle repeat type change
    $('#repeat_type').change(function() {
        var repeatType = $(this).val();
        
        // Hide all repeat option sections
        $('#customIntervalSection').hide();
        $('#repeatDaysSection').hide();
        $('#repeatUntilSection').hide();
        
        if (repeatType === 'custom') {
            $('#customIntervalSection').show();
            $('#repeatDaysSection').show();
            $('#repeatUntilSection').show();
        } else if (repeatType !== 'none') {
            $('#repeatUntilSection').show();
        }
    });

    // Set minimum date-time to current time
    $(document).ready(function() {
        var now = new Date();
        var datetime = now.getFullYear() + '-' + 
                       ('0' + (now.getMonth() + 1)).slice(-2) + '-' + 
                       ('0' + now.getDate()).slice(-2) + 'T' + 
                       ('0' + now.getHours()).slice(-2) + ':' + 
                       ('0' + now.getMinutes()).slice(-2);
        $('#scheduled_at').attr('min', datetime);
    });
</script>
@endpush
@endsection
@extends('admin.layout.app')
@section('content')
<link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Edit Neighbourhood</h2>
    </div>
    <div class="modal-body grid grid-cols-12 gap-4 gap-y-3">
        <div class="col-span-12">
            <!-- Check if there is a success message in the session -->
            @if (session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Deactivation Success/Error Messages -->
            @if (session('deactivation_success'))
                <div class="alert alert-success">
                    {{ session('deactivation_success') }}
                </div>
            @endif

            @if (session('deactivation_error'))
                <div class="alert alert-danger">
                    {{ session('deactivation_error') }}
                </div>
            @endif

            <form action="{{ route('neighborhood.update.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id" value="{{ $neighbourhood->id }}" />
                <div class="grid grid-cols-2 gap-4">
                    <div class="input-form">
                        <label for="country" class="form-label w-full flex flex-col sm:flex-row">
                            Country <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <select name="country" id="country" class="form-control bg-white text-gray-800 border border-gray-300 rounded-md px-3 py-2" required>
                            <option value="" class="text-gray-500">Select Country</option>
                            @foreach ($countries as $country)
                            <option value="{{ $country->id }}"
                                @if ($country->id == 100) selected @endif>
                                {{ $country->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="input-form">
                        <label for="state" class="form-label w-full flex flex-col sm:flex-row">
                            State <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <select name="state" id="state" class="form-control" required>
                            <option value="">Select State</option>
                            <option value="{{ $neighbourhood->state?->id }}"
                                @if($neighbourhood->state?->id) selected @endif>
                                {{ $neighbourhood->state?->name }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mt-3">
                    <div class="input-form">
                        <label for="city" class="form-label w-full flex flex-col sm:flex-row">
                            City <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <select name="city" id="city" class="form-control" required>
                            <option value="">Select City</option>
                        </select>
                    </div>

                    <div class="input-form">
                        <label for="pincode" class="form-label w-full flex flex-col sm:flex-row">
                            Pincode <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" name="pincode" id="pincode" class="form-control"
                            value="{{ $neighbourhood->pincode }}" required>
                    </div>
                </div>
                <!-- Location Input with Suggestions -->
                <div class="input-form mt-3">
                    <label for="geo_addr" class="form-label w-full flex flex-col sm:flex-row">
                        Location <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                    </label>
                    <div class="relative flex items-center">
                        <input type="text" name="geo_addr" value="{{ $neighbourhood->geo_address }}" id="geo_addr" class="form-control flex-grow" autocomplete="off" required>
                        <button type="button" id="openMapButton" class="btn btn-primary ml-3">OpenMap</button>
                        <!-- Suggestions dropdown -->
                        <ul id="suggestions" class="absolute bg-white border border-gray-300 w-full z-10" style="display: none;"></ul>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mt-4">
                    <div class="input-form">
                        <label for="nbd_name" class="form-label w-full flex flex-col sm:flex-row">
                            Neighbourhood Name <span
                                class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" value="{{ $neighbourhood->name }}" name="nbd_name" id="nbd_name" class="form-control"
                            value="" required>
                    </div>
                    <div class="input-form">
                        <label for="nbd_desc" class="form-label w-full flex flex-col sm:flex-row">
                            Neighbourhood Description
                        </label>
                        <input type="text" value="{{ $neighbourhood->description }}" name="nbd_desc" id="nbd_desc" class="form-control"
                            value="">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mt-3">
                    <div class="input-form">
                        <label for="geo_lati" class="form-label w-full flex flex-col sm:flex-row">
                            Latitude <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" value="{{ $neighbourhood->latitude }}" name="geo_lati" id="geo_lati" class="form-control"
                            value="" required>
                    </div>

                    <div class="input-form">
                        <label for="geo_longi" class="form-label w-full flex flex-col sm:flex-row">
                            Longitude <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" value="{{ $neighbourhood->longitude }}" name="geo_longi" id="geo_longi" class="form-control"
                            value="" required>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mt-3">
                    <div class="input-form">
                        <label for="ndb_radius" class="form-label w-full flex flex-col sm:flex-row">
                            Neighbourhood Radius <span
                                class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" value="{{ $neighbourhood->primary_radius }}" name="ndb_radius" id="ndb_radius" class="form-control"
                            required>
                    </div>
                    <div class="input-form">
                        <label for="radius" class="form-label w-full flex flex-col sm:flex-row">
                            Near By Neighbourhood Radius <span
                                class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" value="{{ $neighbourhood->secondary_radius }}" name="radius" id="radius" class="form-control"
                            required>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4 mt-3">
                    <div class="input-form">
                        <label for="coverimage" class="form-label w-full flex flex-col sm:flex-row">
                            Cover Image
                        </label>
                        <input type="file" name="coverimage" id="coverimage" class="form-control">

                        <!-- Show Image (if available) -->
                        @if (!empty($neighbourhood->cover_image))
                        <img id="coverImagePreview"
                            src="{{ Storage::url(str_replace('storage/', '', $neighbourhood->cover_image)) }}"
                            alt="Cover Image"
                            class="mt-2 w-32 h-24 object-cover rounded border border-gray-300">
                        @else
                        <img id="coverImagePreview"
                            src=""
                            alt="Cover Image"
                            class="hidden mt-2 w-32 h-24 object-cover rounded border border-gray-300">
                        @endif
                    </div>
                    
                    <!-- Status Display -->
                    <div class="input-form">
                        <label class="form-label w-full flex flex-col sm:flex-row">
                            Current Status
                        </label>
                        <div class="mt-2">
                            @if($neighbourhood->status == 1)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                    Active
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                    </svg>
                                    Inactive
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
				<div class="grid grid-cols-2 gap-4 mt-3">
                    <div class="input-form">
                        <label for="coverimage" class="form-label w-full flex flex-col sm:flex-row">
                            Created By
                        </label>
                        <div class="mt-2">
                            <span class="text-gray-700 font-medium">{{ $neighbourhood->creator->name ?? 'N/A' }}</span>
                        </div>
                    </div>
                    
                    <!-- Status Display -->
                    <div class="input-form">
                        <label class="form-label w-full flex flex-col sm:flex-row">
                            Updated By
                        </label>
                        <div class="mt-2">
                            <span class="text-gray-700 font-medium">{{ $neighbourhood->updater->name ?? 'N/A' }}</span>
                        </div>
                    </div>
                </div>

                                <!-- Current User Count Warning -->
                @php
                    $userCount = \App\Models\User::where('neighborhood_id', $neighbourhood->id)->count();
                    $totalDependencies = $userCount; // Only check for users
                @endphp

                @if($userCount > 0)
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-yellow-700">
                                This neighborhood has {{ $userCount }} user(s) associated with it.
                                <p class="mt-2 font-medium">To deactivate, all users must be removed from this neighborhood first.</p>
                            </p>
                        </div>
                    </div>
                </div>
                @endif

                <div class="input-form mt-4" id="map" style="width:100%;height:600px;"></div>

                <div class="grid grid-cols-5 gap-4 mt-3">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Action</th>
                                <th>NBN_Name</th>
                                <th>NBN_Location</th>
                                <th>Radius</th>
                                <th>Mbrs_Verified#</th>
								<th>Mbrs_Unverified#</th>
                                <th>Distance(KM)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="tbl"></tbody>
                    </table>
                    
                    <div class="input-form mt-5 grid grid-cols-2 gap-4">
					<!-- Submit Update Button - Left column -->
					<div class="text-left">
						<button type="submit" class="btn btn-primary w-32">Update</button>
					</div>
					
					<!-- Deactivation Button - Right column -->
					<div class="text-right">
						@if($neighbourhood->status == 1)
							@if($totalDependencies == 0)
								<!-- Can deactivate - show deactivation button -->
								<button type="button" 
										id="deactivateBtn" 
										class="btn btn-danger w-32"
										onclick="confirmDeactivation()">
									Deactivate
								</button>
							@else
								<!-- Cannot deactivate - show disabled button with tooltip -->
								<button type="button" 
										class="btn btn-danger w-32 opacity-50 cursor-not-allowed"
										title="Cannot deactivate. There are {{ $userCount }} user(s) associated with this neighborhood.">
									Deactivate
								</button>
							@endif
						@else
							<!-- Already deactivated -->
							<button type="button" class="btn btn-success w-32" disabled>
								Already Deactivated
							</button>
						@endif
					</div>
				</div>
            </form>
            
            <!-- Separate Deactivation Form (for POST request) -->
            @if($neighbourhood->status == 1 && $totalDependencies == 0)
            <form id="deactivateForm" action="{{ route('neighborhood.deactivate', $neighbourhood->id) }}" method="POST" class="hidden">
                @csrf
                @method('POST')
            </form>
            @endif
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>

<!-- Your existing JavaScript code remains the same -->
<script>
    document.getElementById('openMapButton').addEventListener('click', function () {
        const address = document.getElementById('geo_addr').value;
        
        if (address) {
            const mapUrl = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`;
            window.open(mapUrl, '_blank');
        } else {
            alert('Please enter an address first!');
        }
    });
    
    // Deactivation Confirmation
    function confirmDeactivation() {
        if (confirm('Are you sure you want to deactivate this neighborhood?\n\nThis action will set the neighborhood status to inactive (0).\n\nNote: You can only deactivate if no users are associated with this neighborhood.')) {
            document.getElementById('deactivateForm').submit();
        }
    }
</script>

<script>
    $(document).ready(function() {
        // Existing values from backend
        let existingCountry = $('#country').val() || 100;
        let existingState = "{{ $neighbourhood->state_id ?? '' }}";
        let existingCity = "{{ $neighbourhood->city_id ?? '' }}";

        // Load states on page load
        loadStates(existingCountry, existingState, existingCity);

        // Load states when country changes
        $('#country').change(function() {
            let countryId = $(this).val() || 100;
            loadStates(countryId);
        });

        function loadStates(countryId, selectedState = null, selectedCity = null) {
            if (countryId) {
                $.ajax({
                    url: "{{ url('admin/get-states') }}/" + countryId,
                    type: 'GET',
                    success: function(data) {
                        $('#state').empty().append('<option value="">Select State</option>');
                        $.each(data, function(index, value) {
                            $('#state').append('<option value="' + value.id + '">' + value.name + '</option>');
                        });

                        // If state is available, set it and load cities
                        if (selectedState && $('#state option[value="' + selectedState + '"]').length) {
                            $('#state').val(selectedState).trigger('change');
                        } else {
                            $('#city').empty().append('<option value="">Select City</option>');
                        }
                    }
                });
            } else {
                $('#state').empty().append('<option value="">Select State</option>');
                $('#city').empty().append('<option value="">Select City</option>');
            }
        }

        // Load cities when state changes
        $('#state').change(function() {
            let stateId = $(this).val();
            if (stateId) {
                $.ajax({
                    url: "{{ url('admin/get-cities') }}/" + stateId,
                    type: 'GET',
                    success: function(data) {
                        $('#city').empty().append('<option value="">Select City</option>');
                        $.each(data, function(index, value) {
                            $('#city').append('<option value="' + value.id + '">' + value.name + '</option>');
                        });

                        // Restore selected city if available
                        if (existingCity && $('#city option[value="' + existingCity + '"]').length) {
                            $('#city').val(existingCity);
                        }
                    }
                });
            } else {
                $('#city').empty().append('<option value="">Select City</option>');
            }
        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const geoAddrInput = document.getElementById('geo_addr');
        const suggestionsList = document.getElementById('suggestions');
        let timeout = null;
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        // Listen for input changes in the location field
        geoAddrInput.addEventListener('input', function() {
            clearTimeout(timeout);
            const query = this.value.trim();
            if (query.length > 2) {
                timeout = setTimeout(() => {
                    fetch("{{ route('neighborhood.getPlaces') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                query: query
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            // Clear any existing suggestions
                            suggestionsList.innerHTML = '';
                            if (data.places && data.places.length > 0) {
                                data.places.forEach(place => {
                                    const li = document.createElement('li');
                                    li.className = 'cursor-pointer px-3 py-2 hover:bg-gray-100';
                                    li.textContent = place.name;
                                    li.dataset.lat = place.latitude;
                                    li.dataset.lng = place.longitude;
                                    suggestionsList.appendChild(li);
                                });
                                suggestionsList.style.display = 'block';
                            } else {
                                suggestionsList.style.display = 'none';
                            }
                        })
                        .catch(error => console.error('Error fetching places:', error));
                }, 300); // Delay to limit API calls
            } else {
                suggestionsList.style.display = 'none';
            }
        });

        // When a suggestion is clicked, call searchPlace to get detailed info
        suggestionsList.addEventListener('click', function(e) {
            if (e.target && e.target.nodeName === 'LI') {
                const selectedText = e.target.textContent;
                geoAddrInput.value = selectedText;
                suggestionsList.style.display = 'none';

                // Call searchPlace endpoint with the selected address as the query
                fetch("{{ route('neighborhood.searchPlace') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            query: selectedText
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.places && data.places.length > 0) {
                            const place = data.places[0];
                            // Populate the fields with detailed data
                            document.getElementById('nbd_name').value = place.name;
                            document.getElementById('nbd_desc').value = place.name;
                            document.getElementById('geo_lati').value = place.latitude;
                            document.getElementById('geo_longi').value = place.longitude;
                            // Update the map using your updateMap() function
                            if (typeof updateMap === 'function') {
                                updateMap(place.latitude, place.longitude);
                            }
                        }
                    })
                    .catch(error => console.error('Error fetching place details:', error));
            }
        });

        // Hide suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!geoAddrInput.contains(e.target) && !suggestionsList.contains(e.target)) {
                suggestionsList.style.display = 'none';
            }
        });
    });
</script>

<script>
    let map, marker, polygon, geocoder;
    let nearbyPolygons = []; // Tracks secondary polygons
    let nearbyMarkers = [];  // Tracks secondary markers
    let radiusTimeout; // For debouncing radius input
	let hoverInfoWindow; // For hover tooltips
    let userSelections = {}; // FIXED: Store user selections to persist across radius changes
    
    document.getElementById('ndb_radius').addEventListener('input', function() {
        let radius = parseFloat(this.value);
        if (!isNaN(radius) && radius > 0) {
            adjustPolygon(marker.getPosition(), radius * 1000);
        }
    });
    
    function adjustMapZoom(applyBounds = true) {
		if (polygon && applyBounds) {
			const bounds = new google.maps.LatLngBounds();
			polygon.getPath().forEach((point) => {
				bounds.extend(point);
			});
			map.fitBounds(bounds);
		}
	}

	function adjustMapZoomForNearbyNeighborhoods() {
		if (nearbyMarkers.length === 0) return;
		
		const bounds = new google.maps.LatLngBounds();
		
		if (marker) bounds.extend(marker.getPosition());
		nearbyMarkers.forEach(nearbyMarker => bounds.extend(nearbyMarker.getPosition()));
		
		map.fitBounds(bounds, { padding: { top: 50, right: 50, bottom: 50, left: 50 } });
		
		google.maps.event.addListenerOnce(map, 'bounds_changed', function() {
			if (map.getZoom() > 15) map.setZoom(15);
		});
	}
    
    function adjustPolygon(center, radius) {
        if (polygon) {
            polygon.setMap(null);
        }
        const points = [];
        const numSides = 50;
        for (let i = 0; i < numSides; i++) {
            const angle = (i * 360) / numSides;
            const lat = center.lat() + (radius / 111320) * Math.cos(angle * (Math.PI / 180));
            const lng = center.lng() + (radius / (111320 * Math.cos(center.lat() * (Math.PI / 180)))) * Math.sin(angle * (Math.PI / 180));
            points.push(new google.maps.LatLng(lat, lng));
        }
        polygon = new google.maps.Polygon({
            paths: points,
            strokeColor: '#AA0000',
            strokeOpacity: 0.8,
            strokeWeight: 2,
            fillColor: '#AA0000',
            fillOpacity: 0.35
        });
        polygon.setMap(map);
        adjustMapZoom(false);
    }
    
    function clearNearbyMapData() {
        // Clear existing polygons with null checks
        nearbyPolygons.forEach(p => {
            if (p && p.setMap) p.setMap(null);
        });
        nearbyPolygons = [];
        
        // Clear existing markers with null checks
        nearbyMarkers.forEach(m => {
            if (m && m.setMap) m.setMap(null);
        });
        nearbyMarkers = [];
    }
    
    function clearTableData() {
        // Clear table body completely
        $('#tbl').empty();
        
        // Remove any existing event handlers for checkboxes
        $(document).off('change', '.neigh-checkbox');
    }

    // FIXED: Save current checkbox selections before fetching new data
    function saveCurrentSelections() {
        $('.neigh-checkbox').each(function() {
            let id = $(this).data('id');
            userSelections[id] = $(this).is(':checked') ? 1 : 0;
        });
    }

    // FIXED: Restore user's selections after table is regenerated
    function restoreUserSelections() {
        $('.neigh-checkbox').each(function() {
            let id = $(this).data('id');
            
            // If user made a selection for this item, restore it
            if (userSelections.hasOwnProperty(id)) {
                $(this).prop('checked', userSelections[id] === 1);
                $(`input[name="table_data[${id}][selected]"]`).val(userSelections[id]);
            }
        });
    }

    // FIXED: Save current checkbox selections before fetching new data
    function saveCurrentSelections() {
        $('.neigh-checkbox').each(function() {
            let id = $(this).data('id');
            userSelections[id] = $(this).is(':checked') ? 1 : 0;
        });
    }

    // FIXED: Restore user's selections after table is regenerated
    function restoreUserSelections() {
        $('.neigh-checkbox').each(function() {
            let id = $(this).data('id');
            
            // If user made a selection for this item, restore it
            if (userSelections.hasOwnProperty(id)) {
                $(this).prop('checked', userSelections[id] === 1);
                $(`input[name="table_data[${id}][selected]"]`).val(userSelections[id]);
            }
        });
    }

    // FIXED: Save current checkbox selections before fetching new data
    function saveCurrentSelections() {
        $('.neigh-checkbox').each(function() {
            let id = $(this).data('id');
            userSelections[id] = $(this).is(':checked') ? 1 : 0;
        });
    }

    // FIXED: Restore user's selections after table is regenerated
    function restoreUserSelections() {
        $('.neigh-checkbox').each(function() {
            let id = $(this).data('id');
            
            // If user made a selection for this item, restore it
            if (userSelections.hasOwnProperty(id)) {
                $(this).prop('checked', userSelections[id] === 1);
                $(`input[name="table_data[${id}][selected]"]`).val(userSelections[id]);
            }
        });
    }
    
    function initMap() {
        const defaultLocation = {
            lat: parseFloat("{{$neighbourhood->latitude ?? 28.570626}}"),
            lng: parseFloat("{{$neighbourhood->longitude ?? 77.311536}}")
        };
        
        map = new google.maps.Map(document.getElementById('map'), {
            center: defaultLocation,
            zoom: 12
        });
        
        geocoder = new google.maps.Geocoder();
		hoverInfoWindow = new google.maps.InfoWindow();
        marker = new google.maps.Marker({
            position: defaultLocation,
            map: map,
            draggable: true,
            animation: google.maps.Animation.DROP,
			title: 'Current Location'
        });
        
        adjustPolygon(marker.getPosition(), 0);
        
        let autocomplete = new google.maps.places.Autocomplete(
            document.getElementById('geo_addr'),
            { types: ['geocode'] }
        );
        
        autocomplete.addListener('place_changed', function () {
            const place = autocomplete.getPlace();
            if (!place.geometry) return;
            
            document.getElementById('nbd_name').value = place.name || '';
            document.getElementById('nbd_desc').value = place.formatted_address || '';
            document.getElementById('geo_lati').value = place.geometry.location.lat();
            document.getElementById('geo_longi').value = place.geometry.location.lng();
            
            let pincode = '';
            if (place.address_components) {
                for (let component of place.address_components) {
                    if (component.types.includes("postal_code")) {
                        pincode = component.long_name;
                        break;
                    }
                }
            }
            document.getElementById("pincode").value = pincode;
            updateMap(place.geometry.location.lat(), place.geometry.location.lng());
        });
        
        google.maps.event.addListener(marker, 'dragend', function() {
            const newPosition = marker.getPosition();
            adjustPolygon(newPosition, parseFloat(document.getElementById('ndb_radius').value) * 1000);
            document.getElementById('geo_lati').value = newPosition.lat();
            document.getElementById('geo_longi').value = newPosition.lng();
            map.setCenter(newPosition);
            adjustMapZoom();
        });
        
        let defaultRadius = parseFloat("{{$neighbourhood->primary_radius ?? 0}}");
        document.getElementById('ndb_radius').value = defaultRadius;
        if (defaultRadius > 0) {
            adjustPolygon(marker.getPosition(), defaultRadius * 1000);
            adjustMapZoom();
        }
        
        $(document).ready(function() {
            let negbhrlat = parseFloat("{{$neighbourhood->latitude ?? 28.570626}}");
            let negbhrlong = parseFloat("{{$neighbourhood->longitude ?? 77.311536}}");
            let defaultsecRadius = parseFloat("{{$neighbourhood->secondary_radius ?? 0}}");
            
            $('#radius').val(defaultsecRadius);
            
            // Load initial data only if radius > 0
            if (defaultsecRadius > 0) {
                fetchNearbyData(defaultsecRadius, negbhrlat, negbhrlong);
            }
            
            // FIXED: Enhanced radius input handler with debouncing and selection persistence
            $('#radius').on('input', function() {
                let radius = $(this).val().trim();
                
                // Clear previous timeout
                clearTimeout(radiusTimeout);
                
                // FIXED: Save current user selections BEFORE clearing
                saveCurrentSelections();
                
                // Show loading state INSTEAD OF clearing data immediately
                $('#tbl').html('<tr><td colspan="7" class="text-center">Loading...</td></tr>');
                clearNearbyMapData(); // Clear only map, not table yet
                
                // Set new timeout for API call (300ms delay)
                radiusTimeout = setTimeout(function() {
                    if ($.isNumeric(radius) && parseFloat(radius) > 0) {
                        fetchNearbyData(parseFloat(radius), negbhrlat, negbhrlong);
                    } else {
                        // If radius is invalid/empty, clear everything
                        clearTableData();
                        clearNearbyMapData();
                    }
                }, 300);
            });
            
            // FIXED: Also handle on change for when user leaves the field
            $('#radius').on('change', function() {
                let radius = $(this).val().trim();
                clearTimeout(radiusTimeout); // Cancel any pending timeout
                
                // FIXED: Save current user selections BEFORE clearing
                saveCurrentSelections();
                
                clearNearbyMapData();
                
                if ($.isNumeric(radius) && parseFloat(radius) > 0) {
                    fetchNearbyData(parseFloat(radius), negbhrlat, negbhrlong);
                } else {
                    clearTableData();
                }
            });
            
            function fetchNearbyData(radius, lat, long) {
				$.ajax({
					url: "{{ route('nearby.radius.update') }}",
					type: 'GET',
					data: {
						radius: radius,
						lat: lat,
						long: long,
						neighborhood_id: parseInt("{{$neighbourhood->id}}")
					},
					success: function(response) {
						$('#tbl').empty();
						
						if (response && response.length > 0) {
							response.forEach(function(item) {
								$('#tbl').append(`
									<tr>
										<td>
											<input type="hidden" name="table_data[${item.nearbyid}][id]" value="${item.nearbyid}">
											<input type="checkbox" class="neigh-checkbox" data-id="${item.nearbyid}" ${item.is_selected ? 'checked' : ''}>
											<input type="hidden" name="table_data[${item.nearbyid}][selected]" value="${item.is_selected ? 1 : 0}">
										</td>
										<td>${item.name || ''}</td>
										<td>${item.location || ''}</td>
										<td>${(item.radius / 1000).toFixed(2)} km</td>
										<td>${item.verified_members_count || 0}</td>
										<td>${item.unverified_members_count || 0}</td>
										<td>${item.distance ? item.distance.toFixed(2) : '0.00'}</td>
										<td>${item.status || ''}</td>
									</tr>
								`);
								
								// Create marker instead of circle
								const center = new google.maps.LatLng(item.lat, item.lng);
								
								// OPTION 1: Standard Google Maps marker with custom color
								// const mark = new google.maps.Marker({
									// position: center,
									// map: map,
									// icon: {
										// path: google.maps.SymbolPath.CIRCLE,
										// scale: 8, // Adjust size
										// fillColor: item.color || '#0066CC',
										// fillOpacity: 0.9,
										// strokeWeight: 2,
										// strokeColor: '#FFFFFF'
									// },
									// title: item.name || 'Neighborhood'
								// });
								
								// OPTION 2: If you want to use a pin icon instead:
								
								const mark = new google.maps.Marker({
									position: center,
									map: map,
									icon: {
										url: 'http://maps.google.com/mapfiles/ms/icons/blue-dot.png',
										scaledSize: new google.maps.Size(32, 32)
									},
									title: item.name || 'Neighborhood'
								});
								
								
								// OPTION 3: If you want different colors based on status/distance:
								/*
								let markerColor = '#0066CC'; // Default blue
								if (item.distance > 5) markerColor = '#FF0000'; // Red for far
								else if (item.distance > 2) markerColor = '#FF9900'; // Orange for medium
								
								const mark = new google.maps.Marker({
									position: center,
									map: map,
									icon: {
										path: google.maps.SymbolPath.CIRCLE,
										scale: 10,
										fillColor: markerColor,
										fillOpacity: 0.9,
										strokeWeight: 2,
										strokeColor: '#FFFFFF'
									},
									title: item.name || 'Neighborhood'
								});
								*/
								
								// Add hover tooltip
								google.maps.event.addListener(mark, 'mouseover', function() {
									const content = `
										<div style="padding: 8px; min-width: 150px;">
											<strong style="color: #333; font-size: 14px;">${item.name || 'Unknown'}</strong><br>
											<span style="color: #666; font-size: 12px;">Distance: ${item.distance ? item.distance.toFixed(2) : '0.00'} km</span><br>
											<span style="color: #666; font-size: 12px;">Radius: ${(item.radius / 1000).toFixed(2)} km</span><br>
											<span style="color: #666; font-size: 12px;">Members: ${item.members_count || 0}</span>
										</div>
									`;
									hoverInfoWindow.setContent(content);
									hoverInfoWindow.open(map, mark);
								});
								
								google.maps.event.addListener(mark, 'mouseout', function() {
									hoverInfoWindow.close();
								});
								
								nearbyMarkers.push(mark);
								
								// Optionally, you can keep the polygons for visual reference but make them more transparent
								const points = [];
								const numSides = 50;
								
								for (let i = 0; i < numSides; i++) {
									const angle = (i * 360) / numSides;
									const lat = center.lat() + (item.radius / 111320) * Math.cos(angle * (Math.PI / 180));
									const lng = center.lng() + (item.radius / (111320 * Math.cos(center.lat() * (Math.PI / 180)))) * Math.sin(angle * (Math.PI / 180));
									points.push(new google.maps.LatLng(lat, lng));
								}
								
								// Make polygons more subtle (optional - you can remove this if you don't want circles at all)
								const poly = new google.maps.Polygon({
									paths: points,
									strokeColor: item.color || '#0066CC',
									strokeOpacity: 0.4, // More transparent
									strokeWeight: 1, // Thinner
									fillColor: item.color || '#0066CC',
									fillOpacity: 0.1, // Much more transparent
									map: map
								});
								
								nearbyPolygons.push(poly);
							});
							
							restoreUserSelections();
							
							setTimeout(function() {
								adjustMapZoomForNearbyNeighborhoods();
							}, 100);
							
							$(document).off('change', '.neigh-checkbox').on('change', '.neigh-checkbox', function() {
								let id = $(this).data('id');
								let isChecked = $(this).is(':checked') ? 1 : 0;
								userSelections[id] = isChecked;
								$(`input[name="table_data[${id}][selected]"]`).val(isChecked);
							});
						} else {
							$('#tbl').html('<tr><td colspan="7" class="text-center">No nearby neighborhoods found</td></tr>');
						}
					},
					error: function(xhr, status, error) {
						console.error('Error fetching nearby data:', error);
						$('#tbl').html('<tr><td colspan="7" class="text-center text-red-500">Error loading data. Please try again.</td></tr>');
					}
				});
			}
        });
    }
    
    function updateMap(lat, lng) {
        const newPosition = {
            lat: parseFloat(lat),
            lng: parseFloat(lng)
        };
        if (!isNaN(newPosition.lat) && !isNaN(newPosition.lng)) {
            marker.setPosition(newPosition);
            adjustPolygon(newPosition, parseFloat(document.getElementById('ndb_radius').value) * 1000);
            geocoder.geocode({ location: newPosition }, (results, status) => {
                if (status === 'OK' && results[0]) {
                    map.setCenter(newPosition);
                    adjustMapZoom();
                } else {
                    console.error('Geocoder failed due to: ' + status);
                }
            });
        } else {
            console.error('Invalid coordinates:', lat, lng);
        }
    }
    
    window.onload = initMap;
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDKMOSZd7payThjGKvQDXqf45r9exzlhB8&libraries=places&callback=initMap" loading="async" defer></script>

<style>
    #suggestions {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        max-height: 200px;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #ddd;
        z-index: 1000;
    }

    #suggestions li {
        padding: 8px 12px;
        cursor: pointer;
    }

    #suggestions li:hover {
        background-color: #f0f0f0;
    }
</style>
@endsection
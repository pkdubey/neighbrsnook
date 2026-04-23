@extends('admin.layout.app')
@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Create Neighbourhood</h2>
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
            <form id="nb-form" action="{{ route('neighborhood.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div class="input-form">
                        <label for="country" class="form-label w-full flex flex-col sm:flex-row">
                            Country <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <select name="country" id="country" class="form-control bg-white text-gray-800 border border-gray-300 rounded-md px-3 py-2" required>
						  <option value="" class="text-gray-500">Select Country</option>
						  @foreach ($countries as $country)
							<option value="{{ $country->id }}" {{ (string)$country->id === (string)old('country', 100) ? 'selected' : '' }}>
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
						  <option value="">{{ old('state') ? 'Loading...' : 'Select State' }}</option>
						</select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mt-3">
                    <div class="input-form">
                        <label for="city" class="form-label w-full flex flex-col sm:flex-row">
                            City <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <select name="city" id="city" class="form-control" required>
						  <option value="">{{ old('city') ? 'Loading...' : 'Select City' }}</option>
						</select>
                    </div>

                    <div class="input-form">
                        <label for="pincode" class="form-label w-full flex flex-col sm:flex-row">
                            Pincode <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" name="pincode" id="pincode" class="form-control" value="{{ old('pincode') }}" required>
                    </div>
                </div>
                <!-- Location Input with Suggestions -->
                <div class="input-form mt-3">
                    <label for="geo_addr" class="form-label w-full flex flex-col sm:flex-row">
                        Location <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                    </label>
                    <div class="relative flex items-center">
                        <input type="text" name="geo_addr" id="geo_addr" class="form-control flex-grow" autocomplete="off" value="{{ old('geo_addr') }}" required>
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
                        <input type="text" name="nbd_name" id="nbd_name" class="form-control" value="{{ old('nbd_name') }}" required>
                    </div>
                    <div class="input-form">
                        <label for="coverimage" class="form-label w-full flex flex-col sm:flex-row">
                            Cover Image
                        </label>
                        <input type="file" name="coverimage" id="coverimage" class="form-control">
                    </div>
                </div>                

                <div class="grid grid-cols-2 gap-4 mt-3">
                    <div class="input-form">
                        <label for="ndb_radius" class="form-label w-full flex flex-col sm:flex-row">
                            Neighbourhood Radius <span
                                class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" name="ndb_radius" id="ndb_radius" class="form-control" value="{{ old('ndb_radius') }}" required>
                    </div>
                    <div class="input-form">
                        <label for="radius" class="form-label w-full flex flex-col sm:flex-row">
                            Near By Neighbourhood Radius <span
                                class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" name="radius" id="radius" class="form-control" value="{{ old('radius') }}" required>
                    </div>
                </div>
				<input type="hidden" name="geo_lati" id="geo_lati" value="{{ old('geo_lati') }}">
				<input type="hidden" name="geo_longi" id="geo_longi" value="{{ old('geo_longi') }}">
				<input type="hidden" name="nbd_desc" id="nbd_desc" value="{{ old('nbd_desc') }}">
				<!--<div class="grid grid-cols-2 gap-4 mt-3" hidden>
                    <div class="input-form">
                        <label for="geo_lati" class="form-label w-full flex flex-col sm:flex-row">
                            Latitude <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" name="geo_lati" id="geo_lati" class="form-control"
                            value="" required>
                    </div>

                    <div class="input-form">
                        <label for="geo_longi" class="form-label w-full flex flex-col sm:flex-row">
                            Longitude <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" name="geo_longi" id="geo_longi" class="form-control"
                            value="" required>
                    </div>
                </div>
				
                <div class="grid grid-cols-2 gap-4 mt-3" hidden>
					<div class="input-form">
                        <label for="nbd_desc" class="form-label w-full flex flex-col sm:flex-row">
                            Neighbourhood Description <span
                                class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                        </label>
                        <input type="text" name="nbd_desc" id="nbd_desc" class="form-control"
                            value="" required>
                    </div>                    
                </div>-->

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
                        <tbody id="tbl">

                        </tbody>
                    </table>

                    <div class="input-form mt-5">
                        <button type="submit" class="btn btn-primary w-32">Submit</button>
                    </div>
            </form>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    document.getElementById('openMapButton').addEventListener('click', function () {
        const address = document.getElementById('geo_addr').value;
        
        if (address) {
            // Google Map URL ke saath target `_blank`
            const mapUrl = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`;
            window.open(mapUrl, '_blank');
        } else {
            alert('Please enter an address first!');
        }
    });
</script>

<script>
    $(document).ready(function() {
        // Set default country ID to 100 on page load
        let countryId = $('#country').val() || 100;
        loadStates(countryId);

        // Load states when country changes
        $('#country').change(function() {
            let countryId = $(this).val() || 100;
            loadStates(countryId);
        });

        function loadStates(countryId) {
            if (countryId) {
                $.ajax({
                    url: "{{ url('admin/get-states') }}/" + countryId,
                    type: 'GET',
                    success: function(data) {
                        let selectedState = $('#state').val(); // Store state value after success

                        $('#state').empty().append('<option value="">Select State</option>');

                        $.each(data, function(index, value) {
                            $('#state').append('<option value="' + value.id + '">' + value.name + '</option>');
                        });

                        // Restore selected state if it still exists in the new list
                        if (selectedState && $('#state option[value="' + selectedState + '"]').length) {
                            $('#state').val(selectedState).change(); // Trigger state change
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
                    }
                });
            } else {
                $('#city').empty().append('<option value="">Select City</option>');
            }
        });
    });
</script>
<script>
$(function () {
  const oldCountry = "{{ old('country', 100) }}";
  const oldState   = "{{ old('state') }}";
  const oldCity    = "{{ old('city') }}";

  // Only attempt to restore when there is a country context
  if (oldCountry) {
    $.get("{{ url('admin/get-states') }}/" + oldCountry, function(states) {
      const $state = $('#state').empty().append('<option value="">Select State</option>');
      states.forEach(s => $state.append(`<option value="${s.id}">${s.name}</option>`));
      if (oldState) $state.val(oldState);

      if (oldState) {
        $.get("{{ url('admin/get-cities') }}/" + oldState, function(cities) {
          const $city = $('#city').empty().append('<option value="">Select City</option>');
          cities.forEach(c => $city.append(`<option value="${c.id}">${c.name}</option>`));
          if (oldCity) $city.val(oldCity);
        });
      } else {
        $('#city').empty().append('<option value="">Select City</option>');
      }
    });
  }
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
    let NearNeighbourhoodData = []; // Define globally
    let hoverInfoWindow; // For showing hover tooltips
    let nearbyPolygons = []; // Store references to nearby polygons
    let nearbyMarkers = []; // Store references to nearby markers
    let isUserZoomed = false; // Track if user has manually zoomed
    let isUserInteracting = false; // Track if user is interacting with the map
    let lastZoomLevel = null; // Store the last zoom level

    // Add event listeners to track user interaction
    function trackUserInteraction() {
        // Track when user manually zooms
        google.maps.event.addListener(map, 'zoom_changed', function() {
            const currentZoom = map.getZoom();
            
            // If zoom changed by user (not programmatically)
            if (lastZoomLevel !== null && Math.abs(lastZoomLevel - currentZoom) > 0.1) {
                isUserZoomed = true;
            }
            lastZoomLevel = currentZoom;
        });
        
        // Track when user manually pans/drags the map
        google.maps.event.addListener(map, 'dragstart', function() {
            isUserInteracting = true;
        });
        
        google.maps.event.addListener(map, 'dragend', function() {
            isUserInteracting = false;
        });
        
        // Track mouse wheel zoom
        google.maps.event.addListener(map, 'mousewheel', function() {
            isUserZoomed = true;
        });
    }

    document.getElementById('ndb_radius').addEventListener('input', function() {
        let radius = parseFloat(this.value);
        if (!isNaN(radius) && radius > 0) {
            adjustPolygon(marker.getPosition(), radius * 1000); // Convert to meters
        }
    });

    function adjustMapZoom(applyBounds = true) {
        // Don't adjust zoom if user has manually zoomed or is interacting
        if (isUserZoomed || isUserInteracting) {
            return;
        }
        
        if (polygon && applyBounds) {
            const bounds = new google.maps.LatLngBounds();
            polygon.getPath().forEach((point) => {
                bounds.extend(point);
            });
            map.fitBounds(bounds);
        }
    }

    // Auto-adjust zoom to fit all nearby neighborhoods
    function adjustMapZoomForNearbyNeighborhoods() {
        // Don't adjust zoom if user has manually zoomed or is interacting
        if (isUserZoomed || isUserInteracting) {
            return;
        }
        
        // Create bounds object to encompass all markers and polygons
        const bounds = new google.maps.LatLngBounds();
        
        // Always include the main marker in bounds
        if (marker) {
            bounds.extend(marker.getPosition());
        }
        
        // Include all nearby neighborhood centers in bounds
        nearbyMarkers.forEach(function(nearbyMarker) {
            bounds.extend(nearbyMarker.getPosition());
        });
        
        // Also include polygon bounds for better visualization
        nearbyPolygons.forEach(function(poly) {
            const path = poly.getPath();
            for (let i = 0; i < path.getLength(); i++) {
                bounds.extend(path.getAt(i));
            }
        });
        
        // Only adjust zoom if we have nearby neighborhoods
        if (nearbyMarkers.length > 0) {
            // Fit bounds with some padding for better visualization
            map.fitBounds(bounds, {
                padding: {
                    top: 50,
                    right: 50,
                    bottom: 50,
                    left: 50
                }
            });
            
            // Optional: Set maximum zoom level to prevent over-zooming
            google.maps.event.addListenerOnce(map, 'bounds_changed', function() {
                if (map.getZoom() > 15) {
                    map.setZoom(15);
                }
            });
        }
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

        // Create main polygon with higher z-index to appear on top
        polygon = new google.maps.Polygon({
            paths: points,
            strokeColor: '#AA0000',
            strokeOpacity: 0.8,
            strokeWeight: 2,
            fillColor: '#AA0000',
            fillOpacity: 0.35,
            zIndex: 1000, // Higher z-index for main polygon
			clickable: false // Add this to disable hover on main polygon too
        });

        polygon.setMap(map);

        // Add mouseover event to main polygon
        google.maps.event.addListener(polygon, 'mouseover', function(e) {
            const content = `
                <div style="padding: 10px; min-width: 200px;">
                    <strong>MAIN NEIGHBORHOOD</strong><br>
                    <strong>Name:</strong> ${document.getElementById('nbd_name').value || 'Not set'}<br>
                    <strong>Location:</strong> ${document.getElementById('geo_addr').value || 'Not set'}<br>
                    <strong>Radius:</strong> ${(radius / 1000).toFixed(2)} km
                </div>
            `;
            hoverInfoWindow.setContent(content);
            hoverInfoWindow.setPosition(center);
            hoverInfoWindow.open(map);
        });

        google.maps.event.addListener(polygon, 'mouseout', function() {
            hoverInfoWindow.close();
        });

        // Page load pe zoom adjust mat kar, sirf ndb_radius se kar
        adjustMapZoom(false);
    }

    // Clear all nearby neighborhood polygons and markers
    function clearNearbyShapes() {
        // Clear polygons
        nearbyPolygons.forEach(function(polygon) {
            polygon.setMap(null);
        });
        nearbyPolygons = [];
        
        // Clear markers
        nearbyMarkers.forEach(function(marker) {
            marker.setMap(null);
        });
        nearbyMarkers = [];
    }

    function initMap() {
        const defaultLocation = { lat: 28.570626, lng: 77.311536 };

        map = new google.maps.Map(document.getElementById('map'), {
            center: defaultLocation,
            zoom: 12,
            gestureHandling: 'greedy' // Better control over user gestures
        });

        // Start tracking user interaction
        trackUserInteraction();
        
        geocoder = new google.maps.Geocoder();

        // Initialize hover InfoWindow
        hoverInfoWindow = new google.maps.InfoWindow();

        // Create main marker with highest z-index to appear on top
        marker = new google.maps.Marker({
            position: defaultLocation,
            map: map,
            draggable: true,
            animation: google.maps.Animation.DROP,
            title: 'Current Location',
            zIndex: 1001 // Highest z-index to ensure it's always on top
        });

        // Add mouseover event to main marker
        google.maps.event.addListener(marker, 'mouseover', function() {
            const lat = marker.getPosition().lat().toFixed(6);
            const lng = marker.getPosition().lng().toFixed(6);
            const content = `
                <div style="padding: 5px; min-width: 120px; font-size: 12px;">
                    <strong style="color: #AA0000;">MAIN</strong><br>
                    <strong>Name:</strong> ${document.getElementById('nbd_name').value || 'Not set'}<br>
                    <strong>Lat, Long:</strong> ${lat}, ${lng}<br>
                    <strong>Radius:</strong> ${document.getElementById('ndb_radius').value || '0'} km
                </div>
            `;
            hoverInfoWindow.setContent(content);
            hoverInfoWindow.open(map, marker);
        });

        google.maps.event.addListener(marker, 'mouseout', function() {
            hoverInfoWindow.close();
        });

        adjustPolygon(marker.getPosition(), 0);

        // Google Autocomplete binding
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
            // Extract pincode from address_components
            let pincode = '';
            if (place.address_components) {
                for (let i = 0; i < place.address_components.length; i++) {
                    let component = place.address_components[i];
                    if (component.types.includes("postal_code")) {
                        pincode = component.long_name;
                        break;
                    }
                }
            }

            document.getElementById("pincode").value = pincode;

            updateMap(place.geometry.location.lat(), place.geometry.location.lng());
        });

        // Marker Drag Event - MODIFIED: Don't adjust zoom when dragging
        google.maps.event.addListener(marker, 'dragstart', function() {
            isUserInteracting = true; // User is interacting
        });

        google.maps.event.addListener(marker, 'dragend', function() {
            isUserInteracting = false; // User stopped interacting
            const newPosition = marker.getPosition();
            adjustPolygon(newPosition, parseFloat(document.getElementById('ndb_radius').value) * 1000);

            // Update Latitude & Longitude in Form Fields
            document.getElementById('geo_lati').value = newPosition.lat();
            document.getElementById('geo_longi').value = newPosition.lng();

            map.setCenter(newPosition);
            // Don't adjust zoom after drag - commented out
            // adjustMapZoom();
        });

        // Radius Input Event
        document.getElementById('ndb_radius').addEventListener('input', function() {
            let radius = parseFloat(this.value);
            if (!isNaN(radius) && radius > 0) {
                adjustPolygon(marker.getPosition(), radius * 1000);
                // Only adjust zoom if user hasn't manually zoomed
                adjustMapZoom();
            }
        });

        // Reset user zoom flag when map is clicked (optional)
        google.maps.event.addListener(map, 'click', function() {
            // Optionally reset the user zoom flag on map click
            // isUserZoomed = false;
        });

        $('#radius').on('input', function() {
			let radius = $(this).val();
			let negbhrlat = marker.getPosition().lat(); // Current marker lat
			let negbhrlong = marker.getPosition().lng(); // Current marker lng

			console.log(negbhrlat, negbhrlong);

			if ($.isNumeric(radius) && radius > 0) {
				$.ajax({
					url: "{{ route('nearby.radius') }}",
					type: 'GET',
					data: {
						radius: radius,
						lat: negbhrlat,
						long: negbhrlong,
					},
					success: function(response) {
						$('#tbl').empty(); // Clear previous table data
						clearNearbyShapes(); // Clear previous map shapes

						console.log(response);

						// Table ko populate karo
						response.forEach(function(item) {
							$('#tbl').append(`
								<tr>
									<td>
										<input type="hidden" name="table_data[${item.nearbyid}][id]" value="${item.nearbyid}">
										<input type="hidden" name="table_data[${item.nearbyid}][selected]" value="0">
										<input type="checkbox" class="neigh-checkbox" name="table_data[${item.nearbyid}][selected]" value="1" data-id="${item.nearbyid}">
									</td>
									<td>${item.name}</td>
									<td>${item.location}</td>
									<td>${item.radius / 1000} km</td>
									<td>${item.verified_members_count || 0}</td>
									<td>${item.unverified_members_count || 0}</td>
									<td>${item.distance.toFixed(2)}</td>
									<td>${item.status}</td>
								</tr>
							`);

							// Google Map pe polygon aur marker draw karo
							const testPoints = [];
							const numSides = 50;
							const center = new google.maps.LatLng(item.lat, item.lng);

							for (let i = 0; i < numSides; i++) {
								const angle = (i * 360) / numSides;
								const lat = center.lat() + (item.radius / 111320) * Math.cos(angle * (Math.PI / 180));
								const lng = center.lng() + (item.radius / (111320 * Math.cos(center.lat() * (Math.PI / 180)))) * Math.sin(angle * (Math.PI / 180));
								testPoints.push(new google.maps.LatLng(lat, lng));
							}

							// SOLUTION: Polygon draw karo WITHOUT hover events
							const nearbyPolygon = new google.maps.Polygon({
								paths: testPoints,
								strokeColor: item.color,
								strokeOpacity: 0.8,
								strokeWeight: 2,
								fillColor: item.color,
								fillOpacity: 0.35,
								map: map,
								zIndex: 1,
								clickable: false // This disables all mouse events including hover
							});

							// Store polygon reference
							nearbyPolygons.push(nearbyPolygon);

							// Marker draw karo WITH hover events (keep this as is)
							const nearbyMarker = new google.maps.Marker({
								position: center,
								map: map,
								icon: {
									url: 'http://maps.google.com/mapfiles/ms/icons/blue-dot.png',
									scaledSize: new google.maps.Size(32, 32)
								},
								title: item.name,
								zIndex: 2 // Medium z-index (higher than polygon but lower than main marker)
							});

							// Add hover events to marker - show all data on mouseover
							google.maps.event.addListener(nearbyMarker, 'mouseover', function() {
								const content = `
									<div style="padding: 5px; min-width: 200px;">
										<strong>${item.name}</strong><br>
										<strong>Location:</strong> ${item.location}<br>
										<strong>Distance:</strong> ${item.distance.toFixed(2)} km<br>
										<strong>Radius:</strong> ${item.radius / 1000} km<br>
										<strong>Members:</strong> ${item.members_count}<br>
										<strong>Status:</strong> ${item.status}
									</div>
								`;
								hoverInfoWindow.setContent(content);
								hoverInfoWindow.open(map, nearbyMarker);
							});

							google.maps.event.addListener(nearbyMarker, 'mouseout', function() {
								hoverInfoWindow.close();
							});

							// Store marker reference
							nearbyMarkers.push(nearbyMarker);
						});

						// Auto-adjust zoom after all nearby neighborhoods are loaded
						// Only adjust if user hasn't manually zoomed
						adjustMapZoomForNearbyNeighborhoods();
					},
					error: function(xhr) {
						console.error(xhr.responseText);
					}
				});
			} else {
				// Clear shapes when radius is invalid
				clearNearbyShapes();
				$('#tbl').empty();
			}
		});
    }

    // Geocode + Adjust Center Based on Boundaries
    function updateMap(lat, lng) {
        const newPosition = {
            lat: parseFloat(lat),
            lng: parseFloat(lng)
        };

        if (!isNaN(newPosition.lat) && !isNaN(newPosition.lng)) {
            marker.setPosition(newPosition);
            adjustPolygon(newPosition, parseFloat(document.getElementById('ndb_radius').value) * 1000);

            geocoder.geocode({
                location: newPosition
            }, (results, status) => {
                if (status === 'OK' && results[0]) {
                    map.setCenter(newPosition);
                    // Only adjust zoom if user hasn't manually zoomed
                    adjustMapZoom();
                } else {
                    console.error('Geocoder failed due to: ' + status);
                }
            });
        } else {
            console.error('Invalid coordinates:', lat, lng);
        }
    }
    // Initialize Map After Load
    window.onload = initMap;
</script>
<!-- Submit-time validation for nearby neighbourhood selection -->
<script>
$(function () {
  const $form = $('#nb-form'); // more reliable than ends-with selector

  function hasNearbyRows() {
    // Count only visible TRs under the tbody; if visibility matters, use :visible
    return $('#tbl').find('tr').length > 0;
  }

  function anyNearbyChecked() {
    return $('#tbl').find('.neigh-checkbox:checked').length > 0;
  }

  // Helper text toggle (optional)
  window.updateNearbyHelper = function updateNearbyHelper() {
    if (hasNearbyRows() && !anyNearbyChecked()) {
      $('#nearby-helper-msg').show();
    } else {
      $('#nearby-helper-msg').hide();
    }
  };

  // Validate on submit
  $form.on('submit', function (e) {
    if (hasNearbyRows() && !anyNearbyChecked()) {
      e.preventDefault();
      e.stopPropagation();
      alert('Please select at least one nearby neighbourhood before submitting.');
      return false;
    }
    // allow submit otherwise
  });

  // Update helper on checkbox change
  $(document).on('change', '.neigh-checkbox', updateNearbyHelper);

  // Observe tbody for row additions/removals; subtree true to catch tr under tbody
  const tbl = document.getElementById('tbl');
  if (tbl) {
    const observer = new MutationObserver(function () {
      updateNearbyHelper();
    });
    observer.observe(tbl, { childList: true, subtree: true });
  }

  // Initial state
  updateNearbyHelper();
});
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
@extends('admin.layout.app')
@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">
            Search Neighbourhood
        </h2>
	</div>
	<div class="modal-body grid grid-cols-12 gap-4 gap-y-3">
        <div class="col-span-12">
			<form id="frmuser" method="GET" class="mb-3">
				<div class="mb-5">
					<h4>Location</h4>
					<input id="searchTextField" name="searchTextField" class="form-control" type="text"
						placeholder="Enter location..." autocomplete="off" />
				</div>
				<div class="d-flex flex-wrap gap-5">
					<button type="submit" id="searchButton" class="btn btn-primary">Search</button>
					<input type="hidden" id="type" name="type">
					<input type="hidden" id="verified" name="verified">
					<input type="hidden" id="unverified" name="unverified">
					<button type="submit" id="searchButtonNearby" class="btn btn-secondary">Nearby Neighborhoods</button>
					<button type="submit" id="searchButtonVerified" class="btn btn-success">Verified User</button>
					<button type="submit" id="searchButtonUnverified" class="btn btn-danger">Unverified User</button>
					<button id="openMapButton" class="btn btn-warning ml-auto">Open Map</button>
				</div>
			</form>		

			<div id="map" class="w-100 border rounded mb-3" style="height: 400px;"></div>

			<div class="table-responsive">
				<table class="table table-bordered">
					<thead class="bg-light">
						<tr>
							<th>#</th>
							<th>N'hood_Name</th>
							<th>N'hood_Location</th>
							<th>Mbrs#</th>
							<th>Radius(KM)</th>
							<th>Nearby NBD Radius(KM)</th>
							<th>Nearby N'hood</th>
							<th>Action</th>
						</tr>
					</thead>
					<tbody id="tbl"></tbody>
				</table>
			</div>
		
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
	<script src="https://unpkg.com/@googlemaps/markerclusterer/dist/index.min.js"></script>
	<script>
	var map;
	var mapLoaded = false;
	var markers = [];
	var circles = [];
	var verifiedCluster = null;
	var unverifiedCluster = null;

	// Cache for row clicks and nearby neighborhoods
	var lastNeighborhoods = [];
	var lastUsers = []; // NEW: Cache users too
	var lastType = 'search';
	var globalBounds;
	var currentDisplayMode = 'search';

	async function isReallyOnline(timeoutMs = 1500) {
		try {
			const controller = new AbortController();
			const t = setTimeout(() => controller.abort(), timeoutMs);
			await fetch("https://www.gstatic.com/generate_204", {
				mode: "no-cors",
				cache: "no-store",
				signal: controller.signal
			});
			clearTimeout(t);
			return true;
		} catch (e) {
			return false;
		}
	}

	function alertOffline() {
		alert("Please check your internet connection and try again.");
	}

	function loadGoogleMaps() {
		var existingScript = document.querySelector('script[src*="maps.googleapis.com"]');
		if (existingScript) existingScript.remove();
		var script = document.createElement('script');
		script.src =
			'https://maps.googleapis.com/maps/api/js?key=AIzaSyBGuZG_79G2RJG2gwy1GSMJKnBbpqad7Ho&callback=initMap&v=' +
			new Date().getTime();
		script.async = true;
		script.defer = true;
		document.head.appendChild(script);
		
		if (window.__mapsWatchdog) clearTimeout(window.__mapsWatchdog);
		window.__mapsWatchdog = setTimeout(async function () {
			const online = await isReallyOnline();
			alertOffline();
			if (online) {
				console.warn("Maps API blocked or slow, retrying...");
				loadGoogleMaps();
			}
		}, 10000);
	}

	function initMap() {
		if (window.__mapsWatchdog) clearTimeout(window.__mapsWatchdog);
		try {
			console.log("Initializing Map...");
			map = new google.maps.Map(document.getElementById('map'), {
				zoom: 5,
				center: { lat: 20.5937, lng: 78.9629 }
			});
			mapLoaded = true;
			
			var searchTerm = $('#searchTextField').val();
			if (searchTerm) {
				$('#frmuser').trigger('submit');
			}
		} catch (error) {
			console.error("Map initialization error:", error);
			setTimeout(loadGoogleMaps, 1000);
		}
	}

	function clearMap() {
		// Clear neighborhood markers and circles
		markers.forEach(marker => {
			if (marker && marker.setMap) marker.setMap(null);
		});
		circles.forEach(circle => {
			if (circle && circle.setMap) circle.setMap(null);
		});
		markers = [];
		circles = [];
		
		// Clear user marker clusters
		if (verifiedCluster) { 
			verifiedCluster.clearMarkers(); 
			verifiedCluster = null; 
		}
		if (unverifiedCluster) { 
			unverifiedCluster.clearMarkers(); 
			unverifiedCluster = null; 
		}
	}

	function addOneNeighborhood(item, isNearby = false) {
		if (!item.latitude || !item.longitude) return;
		
		var position = { lat: parseFloat(item.latitude), lng: parseFloat(item.longitude) };
		var circleColor = isNearby ? "#FF9800" : getRandomColor();
		
		var marker = new google.maps.Marker({
			position,
			map,
			title: item.name,
			icon: isNearby ? "http://maps.google.com/mapfiles/ms/icons/orange-dot.png" : null
		});
		markers.push(marker);
		
		var circle = new google.maps.Circle({
			strokeColor: circleColor,
			strokeOpacity: 0.8,
			strokeWeight: 2,
			fillColor: circleColor,
			fillOpacity: 0.35,
			map,
			center: position,
			radius: (item.primary_radius || 1) * 1000
		});
		circles.push(circle);
		
		var circleBounds = circle.getBounds();
		if (circleBounds) {
			globalBounds.union(circleBounds);
		} else {
			globalBounds.extend(position);
		}
		
		var infoWindow = new google.maps.InfoWindow({
			content: `<div><strong>${item.name}</strong><br>Radius: ${item.primary_radius || 0} KM<br>Members: ${item.member_count || 0}<br>Type: ${isNearby ? 'Nearby' : 'Main'} Neighborhood</div>`
		});
		
		marker.addListener('mouseover', () => infoWindow.open(map, marker));
		marker.addListener('mouseout', () => infoWindow.close());
	}

	function getRandomColor() {
		var letters = "0123456789ABCDEF";
		var color = "#";
		for (var i = 0; i < 6; i++) {
			color += letters[Math.floor(Math.random() * 16)];
		}
		return color;
	}

	function fitAllBounds() {
		if (globalBounds && !globalBounds.isEmpty()) {
			map.fitBounds(globalBounds);
		}
	}

	// UPDATED: Function to show nearby neighborhoods with nested levels
	function showNearbyNeighborhoods() {
		if (!lastNeighborhoods || lastNeighborhoods.length === 0) {
			alert('Please search for neighborhoods first');
			return;
		}
		
		console.log('=== DEBUGGING NESTED NEARBY NEIGHBORHOODS ===');
		console.log('Original lastNeighborhoods data:', JSON.stringify(lastNeighborhoods, null, 2));
		
		currentDisplayMode = 'viewnearbyneigbhborhood';
		clearMap();
		globalBounds = new google.maps.LatLngBounds();
		
		var allNeighborhoods = [];
		var neighborhoodMap = new Map();
		var processedIds = new Set(); // Prevent duplicates
		
		// Recursive function to process neighborhoods at any level
		function processNeighborhood(neighborhood, level = 0, parentName = null) {
			const maxLevels = 3; // Prevent infinite recursion
			if (level > maxLevels || processedIds.has(neighborhood.id)) {
				return;
			}
			
			processedIds.add(neighborhood.id);
			
			// Determine neighborhood type
			var neighborhoodType = level === 0 ? 'Main' : 
								  level === 1 ? 'Level 1 Nearby' : 
								  level === 2 ? 'Level 2 Nearby' : 
								  `Level ${level} Nearby`;
			
			console.log(`${'  '.repeat(level)}Processing ${neighborhoodType}: ${neighborhood.name} (ID: ${neighborhood.id}), Members: ${neighborhood.member_count}`);
			
			if (!neighborhoodMap.has(neighborhood.id)) {
				allNeighborhoods.push({
					...neighborhood,
					isNearby: level > 0,
					neighborhoodLevel: level,
					parentNeighborhood: parentName,
					neighborhoodType: neighborhoodType,
					member_count: neighborhood.member_count || 0
				});
				neighborhoodMap.set(neighborhood.id, true);
			}
			
			// Process nearby neighborhoods recursively
			if (neighborhood.default_nearby_neighborhoods && level < maxLevels) {
				neighborhood.default_nearby_neighborhoods.forEach(function(nearbyRel) {
					if (nearbyRel.default_nearby && !processedIds.has(nearbyRel.default_nearby.id)) {
						processNeighborhood(nearbyRel.default_nearby, level + 1, neighborhood.name);
					}
				});
			}
		}
		
		// Start processing from main neighborhoods (level 0)
		lastNeighborhoods.forEach(function(mainNeighborhood) {
			processNeighborhood(mainNeighborhood, 0);
		});
		
		console.log('Final nested neighborhoods:', allNeighborhoods.length, 'total');
		console.log('=== END DEBUG ===');
		
		// Add all neighborhoods to map with different colors for different levels
		allNeighborhoods.forEach(function(neighborhood) {
			addOneNeighborhood(neighborhood, neighborhood.isNearby, neighborhood.neighborhoodLevel);
		});
		
		updateTableWithAllNeighborhoods(allNeighborhoods);
		
		if (lastUsers && lastUsers.length > 0) {
			addUserMarkers(lastUsers);
		}
		
		fitAllBounds();
	}

	// UPDATED: Function to update table with correct member counts
	function updateTableWithAllNeighborhoods(allNeighborhoods) {
		var html = '';
		
		allNeighborhoods.forEach(function(row, index) {
			var editUrl = "{{ url('/admin/neighborhood_update') }}/" + row.id;
			var nearbyNames = '';
			
			if (!row.isNearby && row.default_nearby_neighborhoods) {
				nearbyNames = row.default_nearby_neighborhoods
					.map(item => item.default_nearby?.name)
					.filter(n => n)
					.join(', ');
			}
			
			var typeIndicator = row.isNearby ? ' (Nearby)' : ' (Main)';
			var parentInfo = row.parentNeighborhood ? ` [Parent: ${row.parentNeighborhood}]` : '';
			
			// Highlight member count for visibility
			var memberCountDisplay = `<span style="font-weight: bold; color: ${row.isNearby ? '#FF9800' : '#2196F3'};">${row.member_count || 0}</span>`;
			
			html += `<tr data-id="${row.id}" style="cursor: pointer; ${row.isNearby ? 'background-color: #fff3e0;' : ''}">
				<td>${index + 1}</td>
				<td>${row.name}${typeIndicator}${parentInfo}</td>
				<td>${row.geo_address || ''}</td>
				<td>${memberCountDisplay}</td>
				<td>${row.primary_radius || ''}</td>
				<td>${row.secondary_radius || ''}</td>
				<td>${nearbyNames}</td>
				<td><a href="${editUrl}" onclick="event.stopPropagation();">Edit</a></td>
			</tr>`;
		});
		
		$('#tbl').html(html);
	}
	function addMarkersAndCircles(data, type) {
		var html = '';
		globalBounds = new google.maps.LatLngBounds();
		clearMap();
		
		currentDisplayMode = type;
		
		if (data.length > 0) {
			map.setCenter({ lat: parseFloat(data[0].latitude), lng: parseFloat(data[0].longitude) });
			map.setZoom(13);
		}
		
		$.each(data, function(index, row) {
			var editUrl = "{{ url('/admin/neighborhood_update') }}/" + row.id;
			var nearbyNames = (row.default_nearby_neighborhoods || [])
				.map(item => item.default_nearby?.name)
				.filter(n => n)
				.join(', ');
			
			html += `<tr data-id="${row.id}" style="cursor: pointer;">
				<td>${index + 1}</td>
				<td>${row.name}</td>
				<td>${row.geo_address || ''}</td>
				<td>${row.member_count ?? 0}</td>
				<td>${row.primary_radius || ''}</td>
				<td>${row.secondary_radius || ''}</td>
				<td>${nearbyNames}</td>
				<td><a href="${editUrl}" onclick="event.stopPropagation();">Edit</a></td>
			</tr>`;
			
			// Always add main neighborhood
			addOneNeighborhood(row, false);
			
			// Add nearby neighborhoods only in viewnearbyneigbhborhood mode
			if (type === "viewnearbyneigbhborhood") {
				(row.default_nearby_neighborhoods || []).forEach(nb => {
					if (nb.default_nearby) {
						addOneNeighborhood(nb.default_nearby, true);
					}
				});
			}
		});
		
		fitAllBounds();
		$('#tbl').html(html);
	}

	$(document).ready(function() {
		loadGoogleMaps();
		
		// Button handlers
		$('#searchButton').click(function(e){ 
			e.preventDefault(); 
			$('#type').val('search'); 
			$('#verified').val(''); 
			$('#unverified').val(''); 
			$('#frmuser').submit(); 
		});
		
		$('#searchButtonNearby').click(function(e){ 
			e.preventDefault();
			showNearbyNeighborhoods();
		});
		
		$('#searchButtonVerified').click(function(e){ 
			e.preventDefault(); 
			$('#type').val('search'); 
			$('#verified').val('true'); 
			$('#unverified').val(''); 
			$('#frmuser').submit(); 
		});
		
		$('#searchButtonUnverified').click(function(e){ 
			e.preventDefault(); 
			$('#type').val('search'); 
			$('#verified').val(''); 
			$('#unverified').val('true'); 
			$('#frmuser').submit(); 
		});
		
		// Row click handler
		$(document).on('click', '#tbl tr[data-id]', function() {
			const id = $(this).data('id');
			if (!id) return;
			
			var selectedNeighborhood = null;
			
			if (currentDisplayMode === 'viewnearbyneigbhborhood') {
				for (let mainNeighborhood of lastNeighborhoods) {
					if (mainNeighborhood.id == id) {
						selectedNeighborhood = mainNeighborhood;
						break;
					}
					if (mainNeighborhood.default_nearby_neighborhoods) {
						for (let nearbyRel of mainNeighborhood.default_nearby_neighborhoods) {
							if (nearbyRel.default_nearby && nearbyRel.default_nearby.id == id) {
								selectedNeighborhood = nearbyRel.default_nearby;
								break;
							}
						}
					}
					if (selectedNeighborhood) break;
				}
			} else {
				selectedNeighborhood = (lastNeighborhoods || []).find(n => n.id == id);
			}
			
			if (!selectedNeighborhood) return;
			
			clearMap();
			globalBounds = new google.maps.LatLngBounds();
			
			addOneNeighborhood(selectedNeighborhood, false);
			
			const nearbyNeighborhoods = (selectedNeighborhood.default_nearby_neighborhoods || [])
				.map(nb => nb.default_nearby)
				.filter(Boolean);
			
			nearbyNeighborhoods.forEach(nearby => {
				addOneNeighborhood(nearby, true);
			});
			
			fitAllBounds();
			
			$('#tbl tr').removeClass('table-active');
			$(this).addClass('table-active');
		});
		
		$('#frmuser').submit(async function(event) {
			event.preventDefault();
			
			if (!navigator.onLine && !(await isReallyOnline())) {
				alertOffline();
				return;
			}
			
			var currentType = $('#type').val();
			
			$.ajax({
				type: 'GET',
				url: "{{ route('neighborhood.data') }}",
				data: {
					searchTextField: $('#searchTextField').val(),
					type: currentType,
					verified: $('#verified').val(),
					unverified: $('#unverified').val()
				},
				dataType: 'json',
				timeout: 15000,
				success: function(response) {
					console.log('API Response:', response);
					
					if (response.status === 'success') {
						// Cache results for row clicks and nearby button
						lastNeighborhoods = response.data || [];
						lastUsers = response.users || []; // NEW: Cache users
						lastType = currentType;
						
						console.log('Debug Info:', response.debug); // NEW: Debug logging
						
						function renderData() {
							clearMap();
							if (response.data?.length > 0) {
								addMarkersAndCircles(response.data, currentType);
							}
							if (response.users?.length > 0) {
								console.log('Adding user markers:', response.users.length, 'users');
								addUserMarkers(response.users);
							} else {
								console.log('No users to add markers for');
							}
						}
						
						if (mapLoaded) {
							renderData();
						} else {
							var checkMap = setInterval(function() {
								if (mapLoaded) { 
									clearInterval(checkMap); 
									renderData(); 
								}
							}, 100);
						}
					} else {
						$('#tbl').html('<tr><td colspan="8">No data found</td></tr>');
					}
				},
				error: async function(xhr, textStatus) {
					console.error('AJAX Error:', xhr, textStatus);
					if (textStatus === 'timeout' || !navigator.onLine || !(await isReallyOnline())) {
						alertOffline();
					} else {
						console.error(xhr.responseText || 'Request failed');
						alert('Error loading data. Please check console for details.');
					}
				}
			});
		});
		
		// UPDATED: User marker function with better debugging
		function addUserMarkers(users) {
			console.log('addUserMarkers called with:', users.length, 'users');
			
			if (!users || users.length === 0) {
				console.log('No users provided to addUserMarkers');
				return;
			}

			// Clear any existing user markers
			if (verifiedCluster) { 
				verifiedCluster.clearMarkers(); 
				verifiedCluster = null; 
			}
			if (unverifiedCluster) { 
				unverifiedCluster.clearMarkers(); 
				unverifiedCluster = null; 
			}
			
			// Create new clusters
			verifiedCluster = new markerClusterer.MarkerClusterer({
				map,
				markers: [],
				renderer: {
					render: ({ count, position }) => new google.maps.Marker({
						position,
						label: { text: String(count), color: "white", fontSize: "12px" },
						icon: { 
							path: google.maps.SymbolPath.CIRCLE, 
							scale: 10 + Math.sqrt(count) * 2, 
							fillColor: "#4CAF50", 
							fillOpacity: 0.8, 
							strokeColor: "#388E3C", 
							strokeWeight: 2 
						}
					})
				}
			});
			
			unverifiedCluster = new markerClusterer.MarkerClusterer({
				map,
				markers: [],
				renderer: {
					render: ({ count, position }) => new google.maps.Marker({
						position,
						label: { text: String(count), color: "white", fontSize: "12px" },
						icon: { 
							path: google.maps.SymbolPath.CIRCLE, 
							scale: 10 + Math.sqrt(count) * 2, 
							fillColor: "#F44336", 
							fillOpacity: 0.8, 
							strokeColor: "#D32F2F", 
							strokeWeight: 2 
						}
					})
				}
			});
			
			const verifiedMarkers = [], unverifiedMarkers = [];
			let validUserCount = 0;
			
			users.forEach(user => {
				// Better validation for user coordinates
				if (!user.latitude || !user.longitude || 
					parseFloat(user.latitude) === 0 || parseFloat(user.longitude) === 0 ||
					isNaN(parseFloat(user.latitude)) || isNaN(parseFloat(user.longitude))) {
					console.log('Skipping user with invalid coordinates:', user.id, user.latitude, user.longitude);
					return;
				}
				
				validUserCount++;
				const position = { lat: parseFloat(user.latitude), lng: parseFloat(user.longitude) };
				
				// Determine if user is verified (handle both boolean and integer)
				const isVerified = user.verified === 1 || user.verified === true;
				
				const marker = new google.maps.Marker({
					position,
					map,
					icon: {
						url: isVerified
							? "http://maps.google.com/mapfiles/ms/icons/green-dot.png"
							: "http://maps.google.com/mapfiles/ms/icons/red-dot.png",
						scaledSize: new google.maps.Size(20, 20) // Smaller size for better visibility
					},
					title: `${user.firstname} ${user.lastname} (${isVerified ? 'Verified' : 'Unverified'})`
				});
				
				const infoWindow = new google.maps.InfoWindow({
					content: `<div style="min-width: 150px">
						<strong>${user.firstname} ${user.lastname}</strong>
						<p>Status: ${isVerified ? 'Verified' : 'Unverified'}</p>
						<p>ID: ${user.id}</p>
						<p>Coordinates: ${user.latitude}, ${user.longitude}</p>
					</div>`
				});
				
				marker.addListener('click', () => infoWindow.open(map, marker));
				
				if (isVerified) {
					verifiedMarkers.push(marker);
				} else {
					unverifiedMarkers.push(marker);
				}
			});
			
			console.log('Valid users with coordinates:', validUserCount);
			console.log('Verified markers:', verifiedMarkers.length);
			console.log('Unverified markers:', unverifiedMarkers.length);
			
			// Add markers to clusters
			if (verifiedMarkers.length > 0) {
				verifiedCluster.addMarkers(verifiedMarkers);
				console.log('Added verified markers to cluster');
			}
			
			if (unverifiedMarkers.length > 0) {
				unverifiedCluster.addMarkers(unverifiedMarkers);
				console.log('Added unverified markers to cluster');
			}
			
			// Don't fit bounds to users - keep focus on neighborhoods
			// But extend bounds slightly if needed
			if (validUserCount > 0) {
				const userBounds = new google.maps.LatLngBounds();
				users.forEach(user => {
					if (user.latitude && user.longitude && 
						parseFloat(user.latitude) !== 0 && parseFloat(user.longitude) !== 0) {
						userBounds.extend(new google.maps.LatLng(
							parseFloat(user.latitude), 
							parseFloat(user.longitude)
						));
					}
				});
				
				// Only extend global bounds, don't fit to user bounds directly
				if (!userBounds.isEmpty()) {
					globalBounds.union(userBounds);
				}
			}
		}
	});
	</script>

	<style>
	#tbl tr[data-id]:hover {
		background-color: #f8f9fa !important;
	}

	#tbl tr.table-active {
		background-color: #e3f2fd !important;
	}

	#tbl tr[data-id] {
		transition: background-color 0.2s ease;
	}
	</style>

	</div>
    </div>
@endsection

/**
 * Outer Marker Neighborhoods Handler
 * Checks if markers are outside the primary radius and loads nearby neighborhoods
 */

// Store outer marker neighborhoods separately
let outerMarkerNeighborhoods = {
    current_location: [],
    user_address: [],
    document_address: [],
    search_location: []
};

let outerMarkerCircles = [];
let outerMarkerInfoWindows = [];

/**
 * Check if a marker is within the primary radius
 */
function isMarkerWithinRadius(markerLat, markerLng, centerLat, centerLng, radiusKm) {
    const distance = calculateHaversineDistance(markerLat, markerLng, centerLat, centerLng);
    return distance <= radiusKm;
}

/**
 * Load neighborhoods for markers that are outside the primary radius
 */
function loadNeighborhoodsForOuterMarker(markerLat, markerLng, markerType, markerName = '') {
    console.log(`Loading neighborhoods for outer marker: ${markerType} at ${markerLat}, ${markerLng}`);

    // Show loading notification
    showNotification(`Searching neighborhoods near ${markerName || markerType}...`, 'info');

    // Call the backend API to get nearby neighborhoods
    fetch("{{ route('admin.nearby.from.coordinates') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            latitude: markerLat,
            longitude: markerLng,
            radius: 10, // Search within 10km radius
            exclude_neighborhood_id: {{ $user->neighborhood_id ?? 0 }},
            user_id: {{ $user->id }}
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.neighborhoods && data.neighborhoods.length > 0) {
            console.log(`Found ${data.neighborhoods.length} neighborhoods near ${markerType}`);
            
            // Store the neighborhoods
            outerMarkerNeighborhoods[markerType] = data.neighborhoods;
            
            // Display them on the map
            displayOuterMarkerNeighborhoods(data.neighborhoods, markerType);
            
            // Show success notification
            showNotification(
                `Found ${data.neighborhoods.length} neighborhood(s) near ${markerName || markerType}`, 
                'success'
            );
            
            // Update legend
            updateOuterMarkerLegend(markerType);
        } else {
            console.log(`No neighborhoods found near ${markerType}`);
            showNotification(`No neighborhoods found near ${markerName || markerType}`, 'info');
        }
    })
    .catch(error => {
        console.error('Error loading outer marker neighborhoods:', error);
        showNotification('Error loading nearby neighborhoods', 'error');
    });
}

/**
 * Display neighborhoods on map for outer markers
 */
function displayOuterMarkerNeighborhoods(neighborhoods, markerType) {
    if (!map || !neighborhoods || neighborhoods.length === 0) return;

    // Color coding for different marker types
    const colorMap = {
        'current_location': '#FF6B6B',      // Red
        'user_address': '#4ECDC4',          // Teal
        'document_address': '#95E1D3',      // Light Green
        'search_location': '#F38181'        // Pink
    };

    const color = colorMap[markerType] || '#FF6B6B';

    neighborhoods.forEach((neighborhood, index) => {
        if (!neighborhood.latitude || !neighborhood.longitude) return;

        const position = {
            lat: parseFloat(neighborhood.latitude),
            lng: parseFloat(neighborhood.longitude)
        };

        const radiusInMeters = (neighborhood.primary_radius || 5) * 1000;

        // Create circle for the neighborhood
        const circle = new google.maps.Circle({
            strokeColor: color,
            strokeOpacity: 0.8,
            strokeWeight: 2,
            strokeDashArray: [10, 5],
            fillColor: color,
            fillOpacity: 0.15,
            map: map,
            center: position,
            radius: radiusInMeters,
            clickable: true,
            zIndex: 600 + index
        });

        outerMarkerCircles.push(circle);

        // Create marker for the neighborhood center
        const marker = new google.maps.Marker({
            position: position,
            map: map,
            title: `${neighborhood.name} (Near ${markerType.replace('_', ' ')})`,
            icon: {
                path: google.maps.SymbolPath.CIRCLE,
                scale: 10,
                fillColor: color,
                fillOpacity: 1,
                strokeColor: '#FFFFFF',
                strokeWeight: 2,
                labelOrigin: new google.maps.Point(0, -15)
            },
            label: {
                text: neighborhood.member_count.toString(),
                color: '#FFFFFF',
                fontSize: '11px',
                fontWeight: 'bold'
            },
            zIndex: 650 + index
        });

        outerMarkerCircles.push(marker);

        // Create info window
        const infoContent = createOuterMarkerInfoWindowContent(neighborhood, markerType);
        const infoWindow = new google.maps.InfoWindow({
            content: infoContent,
            maxWidth: 350
        });

        outerMarkerInfoWindows.push(infoWindow);

        // Add click listeners
        marker.addListener('click', () => {
            closeAllOuterMarkerInfoWindows();
            infoWindow.open(map, marker);
        });

        circle.addListener('click', () => {
            closeAllOuterMarkerInfoWindows();
            infoWindow.open(map, marker);
        });
    });
}

/**
 * Create info window content for outer marker neighborhoods
 */
function createOuterMarkerInfoWindowContent(neighborhood, markerType) {
    const radius = neighborhood.primary_radius || 5;
    const distance = neighborhood.distance ? parseFloat(neighborhood.distance).toFixed(2) : 'N/A';
    const memberCount = neighborhood.member_count || 0;
    const verifiedCount = neighborhood.verified_count || 0;

    const markerTypeLabel = markerType.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
    
    const colorMap = {
        'current_location': '#FF6B6B',
        'user_address': '#4ECDC4',
        'document_address': '#95E1D3',
        'search_location': '#F38181'
    };
    const color = colorMap[markerType] || '#FF6B6B';

    return `
        <div style="padding: 16px; max-width: 320px;">
            <!-- Header -->
            <div style="display: flex; align-items: center; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 2px solid ${color};">
                <span style="font-size: 20px; margin-right: 8px;">📍</span>
                <div>
                    <h4 style="font-weight: 700; color: #1a202c; font-size: 16px; margin: 0;">
                        ${escapeHtml(neighborhood.name)}
                    </h4>
                    <span style="color: ${color}; font-size: 11px; font-weight: 600;">
                        Near ${markerTypeLabel}
                    </span>
                </div>
            </div>

            <!-- Member Statistics -->
            <div style="background: #f7fafc; border-radius: 8px; padding: 12px; margin-bottom: 12px;">
                <div style="display: flex; align-items: center; margin-bottom: 8px;">
                    <i class="fas fa-users" style="color: #4a5568; width: 18px; margin-right: 8px;"></i>
                    <div>
                        <span style="font-size: 13px; color: #4a5568;">Total Members</span>
                        <div style="font-weight: 700; color: #2d3748; font-size: 18px;">${memberCount}</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center;">
                    <i class="fas fa-check-circle" style="color: #48bb78; width: 18px; margin-right: 8px;"></i>
                    <div>
                        <span style="font-size: 13px; color: #4a5568;">Verified Members</span>
                        <div style="font-weight: 600; color: #2d3748; font-size: 16px;">${verifiedCount}</div>
                    </div>
                </div>
            </div>

            <!-- Distance and Radius -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px;">
                <div style="background: #edf2f7; border-radius: 6px; padding: 6px;">
                    <span style="font-size: 11px; color: #718096;">Distance</span>
                    <div style="font-weight: 600; color: #2d3748; font-size: 13px;">${distance} km</div>
                </div>
                <div style="background: #edf2f7; border-radius: 6px; padding: 6px;">
                    <span style="font-size: 11px; color: #718096;">Radius</span>
                    <div style="font-weight: 600; color: #2d3748; font-size: 13px;">${radius} km</div>
                </div>
            </div>

            <!-- Action Button -->
            <div style="display: flex; gap: 8px; margin-top: 12px;">
                <button onclick="zoomToNearbyNeighborhood(${neighborhood.latitude}, ${neighborhood.longitude}, ${radius})"
                        style="flex: 1; background: ${color}; color: white; border: none; padding: 8px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-search" style="margin-right: 4px;"></i> Zoom to Area
                </button>
            </div>
        </div>
    `;
}

/**
 * Close all outer marker info windows
 */
function closeAllOuterMarkerInfoWindows() {
    outerMarkerInfoWindows.forEach(infoWindow => {
        if (infoWindow) {
            infoWindow.close();
        }
    });
}

/**
 * Clear all outer marker neighborhoods from map
 */
function clearOuterMarkerNeighborhoods() {
    outerMarkerCircles.forEach(item => {
        if (item && item.setMap) {
            item.setMap(null);
        }
    });

    closeAllOuterMarkerInfoWindows();

    outerMarkerCircles = [];
    outerMarkerInfoWindows = [];
    outerMarkerNeighborhoods = {
        current_location: [],
        user_address: [],
        document_address: [],
        search_location: []
    };

    // Hide outer marker legends
    const legendItems = ['outerCurrentLocationLegend', 'outerUserAddressLegend', 'outerDocumentAddressLegend', 'outerSearchLocationLegend'];
    legendItems.forEach(id => {
        const element = document.getElementById(id);
        if (element) element.style.display = 'none';
    });
}

/**
 * Update legend for outer marker neighborhoods
 */
function updateOuterMarkerLegend(markerType) {
    const legendMap = {
        'current_location': 'outerCurrentLocationLegend',
        'user_address': 'outerUserAddressLegend',
        'document_address': 'outerDocumentAddressLegend',
        'search_location': 'outerSearchLocationLegend'
    };

    const legendId = legendMap[markerType];
    if (legendId) {
        const legendElement = document.getElementById(legendId);
        if (legendElement) {
            legendElement.style.display = 'flex';
        }
    }
}

/**
 * Check all markers and load neighborhoods for those outside radius
 */
function checkAllMarkersAndLoadNeighborhoods() {
    if (!map || !neighborhoodCircle) return;

    const centerLat = {{ $mapData['latitude'] ?? 0 }};
    const centerLng = {{ $mapData['longitude'] ?? 0 }};
    const primaryRadius = {{ $mapData['primary_radius'] ?? 5 }};

    // Check current location marker
    @if (isset($user->currentLocation) && $user->currentLocation && $user->currentLocation->latitude && $user->currentLocation->longitude)
        const currentLat = {{ $user->currentLocation->latitude }};
        const currentLng = {{ $user->currentLocation->longitude }};
        
        if (!isMarkerWithinRadius(currentLat, currentLng, centerLat, centerLng, primaryRadius)) {
            console.log('Current Location is outside radius');
            loadNeighborhoodsForOuterMarker(currentLat, currentLng, 'current_location', 'Current Location');
        }
    @endif

    // Check document address marker
    @if (!empty($user->address_text))
        // Document address will be checked after geocoding in updateDocumentAddressMarker function
    @endif

    // Check search location (manual) marker
    @php
        $searchLocationLegend = $user->neighborhoodRequests && $user->neighborhoodRequests->autosearch == 0 ? $user->neighborhoodRequests : null;
    @endphp
    @if (isset($searchLocationLegend) && $searchLocationLegend && $searchLocationLegend->latitude && $searchLocationLegend->longitude)
        const searchLat = {{ $searchLocationLegend->latitude }};
        const searchLng = {{ $searchLocationLegend->longitude }};
        
        if (!isMarkerWithinRadius(searchLat, searchLng, centerLat, centerLng, primaryRadius)) {
            console.log('Search Location is outside radius');
            loadNeighborhoodsForOuterMarker(searchLat, searchLng, 'search_location', 'Search Location');
        }
    @endif
}

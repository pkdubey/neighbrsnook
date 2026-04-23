@extends('admin.layout.app')
<style>
    /* Small helpers */
    .doc-img {
        max-height: 120px;
        object-fit: cover;
        display: block;
    }

    /* Map container */
    .map-container {
        width: 100%;
        height: 400px;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        position: relative;
    }

    .map-container .loading-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
    }

    /* Map Legend */
    .map-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        margin-top: 1rem;
        padding: 0.75rem;
        background: white;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        font-size: 0.875rem;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .legend-color {
        width: 16px;
        height: 16px;
        border-radius: 50%;
    }

    .legend-color.circle {
        border: 2px solid #4285F4;
        background: transparent;
    }

    .legend-color.center {
        background: #4285F4;
    }

    .legend-color.current {
        background: #EA4335;
    }
</style>
@section('content')
    <div class="intro-y box mt-3">
        <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
            <h2 class="font-bold text-2xl text-gray-800">Reachout Member Details</h2>
        </div>

        <div class="p-5 space-y-6">

            <!-- Basic Info -->
            <div class="border p-4 rounded">
                <h3 class="font-bold text-xl text-info mb-3">User Information</h3>
                <div class="grid grid-cols-12 gap-4">
                    <!-- Left 6 -->
                    <div class="col-span-12 md:col-span-6">
                        <table class="w-full border border-gray-300 text-base">
                            <tbody>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100 w-1/3">ID</th>
                                    <td class="p-2">{{ $user->id }}</td>
                                </tr>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">Name</th>
                                    <td class="p-2">{{ $user->name }} </td>
                                </tr>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">Email</th>
                                    <td class="p-2">{{ $user->email }}</td>
                                </tr>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">Phone</th>
                                    <td class="p-2">{{ $user->phone_no }}</td>
                                </tr>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">DOB</th>
                                    <td class="p-2">{{ $user->dob ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th class="text-left pl-2 font-semibold bg-gray-100">Gender</th>
                                    <td class="p-2">{{ $user->gender ?? 'N/A' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Right 6 -->
                    <div class="col-span-12 md:col-span-6">
                        <table class="w-full border border-gray-300 text-base">
                            <tbody>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">Address</th>
                                    <td class="p-2">{{ $user->activeReachoutRequest->area }}
                                        {{ $user->activeReachoutRequest->city->name ?? '' }},
                                        {{ $user->activeReachoutRequest->state->name ?? '' }}
                                        {{ $user->activeReachoutRequest->pincode }}</td>
                                </tr>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">City</th>
                                    <td class="p-2">{{ $user->activeReachoutRequest->city->name ?? 'N/A' }}</td>
                                </tr>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">State</th>
                                    <td class="p-2">{{ $user->activeReachoutRequest->state->name ?? 'N/A' }}</td>
                                </tr>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">Country</th>
                                    <td class="p-2">{{ $user->activeReachoutRequest->country->name ?? 'N/A' }}</td>
                                </tr>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">Pincode</th>
                                    <td class="p-2">{{ $user->pincode ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th class="text-left pl-2 font-semibold bg-gray-100">Joined</th>
                                    <td class="p-2">{{ $user->created_at->format('d-m-y') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>


                    <div class="col-span-12 md:col-span-6">

                        <table class="w-full border border-gray-300 text-base">
                            <thead>
                                <tr>
                                    <th colspan="2" class="text-center font-bold text-xl text-info bg-gray-200 py-2">
                                        Reachout Request
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">
                                        Requested Address
                                    </th>
                                    <td class="p-2">{{ $user->activeReachoutRequest->area }}
                                        {{ $user->activeReachoutRequest->city->name ?? '' }}
                                        {{ $user->activeReachoutRequest->state->name ?? '' }},
                                        {{ $user->activeReachoutRequest->pincode }}</td>
                                </tr>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">
                                        Area
                                    </th>
                                    <td class="p-2">{{ $user->activeReachoutRequest->area ?? 'N/A' }}</td>
                                </tr>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">
                                        Pincode
                                    </th>
                                    <td class="p-2">{{ $user->activeReachoutRequest->pincode ?? 'N/A' }}</td>
                                </tr>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left pl-2 font-semibold bg-gray-100">
                                        Status
                                    </th>
                                    <td class="p-2">
                                        <span class="text-yellow-600 font-bold">Pending</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                    </div>

                    <!-- Map Section -->
                    <div class="col-span-12">
                        <h3 class="font-bold text-xl text-info mb-3">Location Map</h3>

                        @php
                            // Get nearest neighborhood from database
                            $nearestNeighborhood = null;
                            $userLat = $user->activeReachoutRequest->latitude ?? ($user->latitude ?? 0);
                            $userLng = $user->activeReachoutRequest->longitude ?? ($user->longitude ?? 0);

                            if ($userLat && $userLng) {
                                $nearestNeighborhood = \App\Models\Neighborhood::selectRaw(
                                    '*, ( 6371 * acos( cos( radians(?) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians(?) ) + sin( radians(?) ) * sin( radians( latitude ) ) ) ) AS distance',
                                    [$userLat, $userLng, $userLat],
                                )
                                    ->having('distance', '<=', 50)
                                    ->orderBy('distance')
                                    ->first();
                            }

                            $neighborhoodLat = $nearestNeighborhood->latitude ?? 0;
                            $neighborhoodLng = $nearestNeighborhood->longitude ?? 0;
                            $neighborhoodName = $nearestNeighborhood->name ?? 'Unknown';
                            $primaryRadius = $nearestNeighborhood->primary_radius ?? 5;
                            
                            // Get all neighborhoods within 3km
                            $nearbyNeighborhoods = [];
                            if ($userLat && $userLng) {
                                $nearbyNeighborhoods = \App\Models\Neighborhood::selectRaw(
                                    '*, ( 6371 * acos( cos( radians(?) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians(?) ) + sin( radians(?) ) * sin( radians( latitude ) ) ) ) AS distance',
                                    [$userLat, $userLng, $userLat],
                                )
                                    ->having('distance', '<=', 3)
                                    ->orderBy('distance')
                                    ->get();
                            }
                        @endphp

                        @if ($neighborhoodLat && $neighborhoodLng && $neighborhoodLat != 0 && $neighborhoodLng != 0)
                            <!-- Map Container -->
                            <div class="map-container" id="map">
                                <div class="loading-overlay">
                                    <div class="text-center">
                                        <i class="fas fa-spinner fa-spin text-3xl text-primary mb-3"></i>
                                        <p class="text-gray-600">Loading map...</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Map Legend -->
                            <div class="map-legend">
                                <div class="legend-item">
                                    <div class="legend-color current"></div>
                                    <span>User Location</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-color" style="background: #10B981;"></div>
                                    <span>Neighborhoods (within 3km)</span>
                                </div>
                                <!--<div class="legend-item">
                                    <div class="legend-color circle"></div>
                                    <span>Neighborhood Radius</span>
                                </div>-->
                            </div>
                        @else
                            <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <p class="text-gray-500 text-center">No location data available</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Reachout Request -->
            <div class="border p-4 rounded">
                <h3 class="font-bold text-xl text-info mb-3">Reachout Request</h3>
                @if ($user->activeReachoutRequest)
                    <!-- Modal -->
                    <div id="imageModal"
                        class="fixed inset-0 bg-black bg-opacity-70 hidden items-center justify-center z-50">
                        <div class="relative bg-white rounded-lg shadow-lg max-w-3xl w-full p-4">
                            <!-- Close Button -->
                            <button onclick="closeImageModal()"
                                class="absolute top-2 right-2 text-white hover:text-red-500 text-2xl font-bold">
                                ✕
                            </button>

                            <!-- Image -->
                            <img id="modalImage" src="" alt="Document Image" style="height: 450px; width: 650px;"
                                class="max-h-[50vh] mx-auto rounded">
                        </div>
                    </div>


                    <div class="border p-4 rounded">
                        <h3 class="font-bold text-lg mb-3 bg-gray-200 cursor-pointer p-5" onclick="toggleSection('docs')">
                            Documents ▼</h3>

                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4" id="docs">
                            @php
                                $documents = [
                                    'Passport' => $user->passport,
                                    'Aadhar' => $user->aadhar,
                                    'Voter ID' => $user->voter_id,
                                    'Driving License' => $user->driving_license,
                                    'Rent Docs' => $user->rent_docs,
                                ];
                                $allDocsEmpty = true;
                            @endphp

                            @foreach ($documents as $label => $value)
                                @php
                                    if (is_string($value)) {
                                        $decoded = json_decode($value, true);
                                    } elseif (is_array($value)) {
                                        $decoded = $value;
                                    } else {
                                        $decoded = [];
                                    }
                                @endphp

                                @if ($decoded && !empty($decoded))
                                    @php $allDocsEmpty = false; @endphp
                                    <div>
                                        <strong>{{ $label }}</strong>
                                        <div class="mt-2 flex flex-wrap gap-2">
                                            {{-- front/back pair --}}
                                            @if (isset($decoded['front']) && isset($decoded['back']))
                                                <img src="{{ route('admin.image', ['path' => 'storage/' . $decoded['front']]) }}"
                                                    class="doc-img rounded border cursor-pointer"
                                                    onclick="openImageModal(this.src)" alt="front">

                                                <img src="{{ route('admin.image', ['path' => 'storage/' . $decoded['back']]) }}"
                                                    class="doc-img rounded border cursor-pointer"
                                                    onclick="openImageModal(this.src)" alt="back">
                                            @elseif(is_array($decoded))
                                                @foreach ($decoded as $doc)
                                                    <img src="{{ route('admin.image', ['path' => 'storage/' . $doc]) }}"
                                                        class="doc-img rounded border cursor-pointer"
                                                        onclick="openImageModal(this.src)" alt="doc">
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach

                            @if ($allDocsEmpty)
                                <div class="mt-2">N/A</div>
                            @endif
                        </div>
                    </div>


                    <script>
                        function openImageModal(src) {
                            document.getElementById('modalImage').src = src;
                            document.getElementById('imageModal').classList.remove('hidden');
                            document.getElementById('imageModal').classList.add('flex');
                        }

                        function closeImageModal() {
                            document.getElementById('imageModal').classList.add('hidden');
                            document.getElementById('imageModal').classList.remove('flex');
                        }
                    </script>
                    <div class="mt-4">
                        <div class="border border-gray-300 p-5 rounded-lg shadow-sm bg-white">
                            <h3 class="font-bold text-lg text-blue-700 mb-4">📩 Reachout Request Action</h3>

                            <form method="POST" action="{{ route('admin.reachout.process', $user->id) }}">
                                @csrf

                                <div class="grid grid-cols-12 gap-5">

                                    <!-- Neighbourhood dropdown -->
                                    <div class="col-span-12 md:col-span-6">
                                        <label class="block mb-1 font-semibold">Select Neighbourhood</label>
                                        <select name="neighbourhood_id" id="neighbourhood_dropdown" class="form-control"
                                            required>
                                            <option value="">-- Select Neighbourhood --</option>
                                            @foreach ($neighbourhoods as $nbd)
                                                <option value="{{ $nbd->id }}">{{ $nbd->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Message Templates Dropdown -->
                                    <div class="col-span-12 md:col-span-12">
                                        <label class="block mb-1 font-semibold">Select Message Template</label>
                                        <select id="message_template" class="form-control h-auto" size="4">
                                            <option value="">-- Select Message --</option>

                                            <option
                                                value="Great news! Neighbrsnook is now in your area. Please go ahead and finish your registration. We look forward to having you onboard.">
                                                Great news! Neighbrsnook is now in your area. Please go ahead and finish
                                                your registration. We look forward to having you onboard.
                                            </option>

                                            <!-- <option value="Great news! Your reachout request for {neighbourhood} has been successfully processed.

Please complete your third step to unlock access to your neighbourhood.">
        Great news! Your reachout request for {neighbourhood} has been successfully processed.
        Please Continue Your Registration to unlock access to your neighbourhood.
                                </option>

                                <option value="You’re all set! Your reachout request for {neighbourhood} is complete.

Finish your third step and start engaging with your neighbours today.">
        You’re all set! Your reachout request for {neighbourhood} is complete.
        You’re Almost There! start engaging with your neighbours today.
                                </option> -->
                                        </select>
                                    </div>

                                    <!-- Remarks -->
                                    <div class="col-span-12">
                                        <label class="block mb-1 font-semibold">Remarks (Editable)</label>
                                        <textarea name="remarks" id="remarks" rows="5" class="form-control"
                                            placeholder="Selected message will appear here..." required></textarea>
                                    </div>

                                </div>

                                <div class="mt-5 flex gap-4">
                                    <button type="submit" name="action" value="approve" class="btn btn-primary px-5">✅
                                        Approve</button>
                                    <button type="submit" name="action" value="reject" class="btn btn-danger px-5">❌
                                        Reject</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @else
                    <p class="text-gray-500 italic">No Reachout Request Found.</p>
                @endif
            </div>


        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- Magnific Popup -->
    <script>
        $(document).ready(function() {
            $('.popup-link').magnificPopup({
                type: 'image',
                gallery: {
                    enabled: true
                }
            });
        });
    </script>


    <script>
        document.getElementById('message_template').addEventListener('change', function() {
            const template = this.value;
            const neighbourhoodSelect = document.getElementById('neighbourhood_dropdown');
            const neighbourhoodName = neighbourhoodSelect.options[neighbourhoodSelect.selectedIndex]?.text ||
                'your neighbourhood';

            if (template) {
                const finalMessage = template.replace(/{neighbourhood}/g, neighbourhoodName);
                document.getElementById('remarks').value = finalMessage;
            }
        });

        // Optional: update message if neighbourhood changes after selecting template
        document.getElementById('neighbourhood_dropdown').addEventListener('change', function() {
            const remarks = document.getElementById('remarks').value;
            if (remarks && remarks.includes('{neighbourhood}')) {
                const neighbourhoodName = this.options[this.selectedIndex]?.text || 'your neighbourhood';
                document.getElementById('remarks').value = remarks.replace(/{neighbourhood}/g, neighbourhoodName);
            }
        });
    </script>

    <!-- Google Maps API -->
    <script
        src="https://maps.googleapis.com/maps/api/js?key=AIzaSyAExRKvBdk1Fb2kocuBS-QlPt-dQC6uBQU&libraries=geometry,places"
        async defer></script>

    <script>
        let map = null;
        let neighborhoodCircle = null;
        let neighborhoodMarker = null;
        let userLocationMarker = null;
        let nearbyMarkers = [];
        let nearbyCircles = [];
        
        const nearbyNeighborhoods = @json($nearbyNeighborhoods ?? []);

        function initMap() {
            const neighborhoodLat = parseFloat("{{ $neighborhoodLat }}") || 0;
            const neighborhoodLng = parseFloat("{{ $neighborhoodLng }}") || 0;
            const userLat = parseFloat("{{ $userLat }}") || 0;
            const userLng = parseFloat("{{ $userLng }}") || 0;
            const primaryRadius = parseFloat("{{ $primaryRadius }}") || 5;

            if (typeof google === 'undefined' || typeof google.maps === 'undefined') {
                console.error('Google Maps API not loaded');
                return;
            }

            if (neighborhoodLat && neighborhoodLng && neighborhoodLat !== 0 && neighborhoodLng !== 0) {
                const mapCenter = {
                    lat: userLat || neighborhoodLat,
                    lng: userLng || neighborhoodLng
                };

                try {
                    const mapElement = document.getElementById("map");
                    if (!mapElement) {
                        console.error('Map container element not found');
                        return;
                    }

                    map = new google.maps.Map(mapElement, {
                        center: mapCenter,
                        zoom: 13,
                        gestureHandling: 'greedy',
                        mapTypeControl: true,
                        streetViewControl: false,
                        fullscreenControl: true,
                        zoomControl: true
                    });

                    const loadingOverlay = document.querySelector('.loading-overlay');
                    if (loadingOverlay) {
                        loadingOverlay.style.display = 'none';
                    }

                    // Remove nearest neighborhood marker and circle - only show user location
                    // Add user location marker
                    if (userLat && userLng && userLat !== 0 && userLng !== 0) {
                        userLocationMarker = new google.maps.Marker({
                            position: {
                                lat: userLat,
                                lng: userLng
                            },
                            map: map,
                            title: "User Requested Location",
                            icon: {
                                url: "https://maps.google.com/mapfiles/ms/icons/red-dot.png",
                                scaledSize: new google.maps.Size(42, 42)
                            },
                            animation: google.maps.Animation.DROP,
                            zIndex: 1001
                        });

                        const userInfoWindow = new google.maps.InfoWindow({
                            content: `<div style="padding: 8px;"><strong>User Location</strong><br>{{ $user->activeReachoutRequest->area ?? 'Requested Location' }}</div>`
                        });
                        userLocationMarker.addListener('mouseover', () => userInfoWindow.open(map, userLocationMarker));
                        userLocationMarker.addListener('mouseout', () => userInfoWindow.close());
                    }
                    
                    // Add nearby neighborhoods within 3km
                    nearbyNeighborhoods.forEach((neighborhood, index) => {
                        const nbLat = parseFloat(neighborhood.latitude);
                        const nbLng = parseFloat(neighborhood.longitude);
                        const nbRadius = parseFloat(neighborhood.primary_radius) || 5;
                        
                        if (nbLat && nbLng) {
                            const circle = new google.maps.Circle({
                                strokeColor: "#10B981",
                                strokeOpacity: 0.6,
                                strokeWeight: 2,
                                fillColor: "#10B981",
                                fillOpacity: 0.1,
                                map: map,
                                center: { lat: nbLat, lng: nbLng },
                                radius: nbRadius * 1000,
                                zIndex: 500 + index
                            });
                            nearbyCircles.push(circle);
                            
                            const marker = new google.maps.Marker({
                                position: { lat: nbLat, lng: nbLng },
                                map: map,
                                title: neighborhood.name,
                                icon: {
                                    url: "https://maps.google.com/mapfiles/ms/icons/green-dot.png",
                                    scaledSize: new google.maps.Size(35, 35)
                                },
                                zIndex: 600 + index
                            });
                            
                            const infoWindow = new google.maps.InfoWindow({
                                content: `<div style="padding: 8px;"><strong>${neighborhood.name}</strong><br><small>Distance: ${neighborhood.distance.toFixed(2)} km<br>Radius: ${nbRadius} km</small></div>`
                            });
                            marker.addListener('mouseover', () => infoWindow.open(map, marker));
                            marker.addListener('mouseout', () => infoWindow.close());
                            
                            nearbyMarkers.push(marker);
                        }
                    });

                } catch (error) {
                    console.error('Error initializing map:', error);
                }
            }
        }

        // Initialize map when Google Maps API is loaded
        if (typeof google !== 'undefined' && typeof google.maps !== 'undefined') {
            initMap();
        } else {
            window.addEventListener('load', function() {
                setTimeout(initMap, 1000);
            });
        }
    </script>

@endsection

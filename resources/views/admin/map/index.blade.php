<!DOCTYPE html>
<html>
  <head>
    <title>Google Boundary Highlight by Location</title>
    <style>
      #map {
        height: 90vh;
        width: 100%;
      }
      #searchInput {
        position: absolute;
        top: 10px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 5;
        width: 400px;
        padding: 10px;
        font-size: 16px;
      }
    </style>
  </head>
  <body>
    <input id="searchInput" type="text" placeholder="Enter location... (e.g. Sector 62, Noida)" />
    <div id="map"></div>

    <script
      src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I&libraries=places&v=beta&callback=initMap"
      async defer
    ></script>

    <script>
      let map;
      let autocomplete;

      function initMap() {
        // Initialize the map with a default center and zoom level
        map = new google.maps.Map(document.getElementById("map"), {
          center: { lat: 28.6139, lng: 77.2090 }, // Default to Delhi, India
          zoom: 11,
          mapId: "fea2c2e2c1c7dd6e", // Replace with your actual Map ID
        });

        // Set up autocomplete for searching places
        const input = document.getElementById("searchInput");
        autocomplete = new google.maps.places.Autocomplete(input, {
          types: ["geocode"],
        });

        // Listener to trigger when a place is selected
        autocomplete.addListener("place_changed", () => {
          const place = autocomplete.getPlace();

          // If no geometry is found for the place, show an alert
          if (!place.geometry || !place.place_id) {
            alert("No details available for input: '" + place.name + "'");
            return;
          }

          const location = place.geometry.location;
          map.setCenter(location);
          map.setZoom(13);

          // Fetch the boundary data for the selected place
          fetchBoundaryData(place.place_id);
        });
      }

      function fetchBoundaryData(placeId) {
        // Example: fetch the boundary data using Google's API (or a mockup for now)

        // Use the Google Maps API to get the boundary data (for postal code or locality)
        // In practice, replace with actual API calls to fetch real boundaries if needed

        // Sample mockup of GeoJSON data for boundaries (replace with actual data source)
        const geoJsonBoundary = {
          "type": "FeatureCollection",
          "features": [{
            "type": "Feature",
            "geometry": {
              "type": "Polygon",
              "coordinates": [
                [
                  [77.1952, 28.5934],
                  [77.2062, 28.5934],
                  [77.2062, 28.6034],
                  [77.1952, 28.6034],
                  [77.1952, 28.5934]
                ]
              ]
            },
            "properties": {
              "name": "Sample Boundary"
            }
          }]
        };

        // Add the boundary data to the map
        const dataLayer = new google.maps.Data();
        dataLayer.addGeoJson(geoJsonBoundary);
        dataLayer.setMap(map);

        // Style the boundary with specific colors and opacity
        dataLayer.setStyle({
          fillColor: "#FFAAAA",
          fillOpacity: 0.5,
          strokeColor: "#FF0000",
          strokeWeight: 2,
        });
      }
    </script>
  </body>
</html>

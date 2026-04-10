<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nearby Restaurants & Hotels</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet.locatecontrol@0.76.0/dist/L.Control.Locate.min.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    :root {
      --bg-color: #f5f5f5;
      --text-color: #212529;
      --card-bg: #ffffff;
      --primary-color: #4a6fa5;
      --secondary-color: #ff6b6b;
      --accent-color: #6b48ff;
    }
    
    .dark-mode {
      --bg-color: #1a1a2e;
      --text-color: #f8f9fa;
      --card-bg: #16213e;
      --primary-color: #6b48ff;
      --secondary-color: #ff6b6b;
      --accent-color: #4a6fa5;
    }

    body {
      background-color: var(--bg-color);
      color: var(--text-color);
      transition: all 0.3s ease;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 20px;
    }

    h1 {
      text-align: center;
      margin-bottom: 30px;
      color: var(--primary-color);
    }

    .search-container {
      display: flex;
      margin-bottom: 20px;
      gap: 10px;
    }

    #search-input {
      flex: 1;
      padding: 10px 15px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-size: 16px;
      background-color: var(--card-bg);
      color: var(--text-color);
    }

    #search-btn {
      padding: 10px 20px;
      background-color: var(--primary-color);
      color: white;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 16px;
      transition: all 0.2s ease;
    }

    #search-btn:hover {
      background-color: var(--accent-color);
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }

    .filter-buttons {
      display: flex;
      gap: 10px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }

    .filter-btn {
      padding: 8px 15px;
      background-color: var(--card-bg);
      border: 1px solid #ddd;
      border-radius: 4px;
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .filter-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }

    .filter-btn.active {
      background-color: var(--primary-color);
      color: white;
      border-color: var(--primary-color);
    }

    .content {
      display: flex;
      gap: 20px;
    }

    .list-container {
      width: 40%;
      background-color: var(--card-bg);
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      overflow: hidden;
      transition: all 0.3s ease;
    }

    .map-container {
      width: 60%;
      height: 600px;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      overflow: hidden;
    }

    #map {
      height: 100%;
      width: 100%;
    }

    .place-list {
      max-height: 600px;
      overflow-y: auto;
    }

    .place-card {
      padding: 15px;
      border-bottom: 1px solid #eee;
      cursor: pointer;
      transition: background-color 0.3s;
      background-color: var(--card-bg);
    }

    .place-card:hover {
      background-color: rgba(0,0,0,0.05);
    }

    .place-card h3 {
      margin-bottom: 5px;
      color: var(--primary-color);
    }

    .place-card p {
      margin-bottom: 5px;
      color: var(--text-color);
      font-size: 14px;
    }

    .rating {
      display: flex;
      align-items: center;
      margin: 5px 0;
    }

    .stars {
      color: #FFD700;
      margin-right: 5px;
    }

    .distance {
      color: var(--secondary-color);
      font-weight: bold;
    }

    .place-details {
      display: none;
      padding: 15px;
      background-color: rgba(0,0,0,0.05);
    }

    .place-card.active {
      background-color: rgba(74, 111, 165, 0.1);
    }

    .place-card.active .place-details {
      display: block;
    }

    .amenities {
      display: flex;
      flex-wrap: wrap;
      gap: 5px;
      margin-top: 10px;
    }

    .amenity {
      background-color: rgba(74, 111, 165, 0.1);
      color: var(--primary-color);
      padding: 3px 8px;
      border-radius: 4px;
      font-size: 12px;
    }

    .toggle-container {
      display: flex;
      justify-content: flex-end;
      align-items: center;
      margin-bottom: 15px;
      gap: 10px;
    }

    .toggle-switch {
      position: relative;
      display: inline-block;
      width: 50px;
      height: 24px;
    }

    .toggle-switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }

    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      transition: .4s;
      border-radius: 24px;
    }

    .slider:before {
      position: absolute;
      content: "";
      height: 16px;
      width: 16px;
      left: 4px;
      bottom: 4px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
    }

    input:checked + .slider {
      background-color: var(--primary-color);
    }

    input:checked + .slider:before {
      transform: translateX(26px);
    }

    .marker-cluster {
      background-color: rgba(255, 107, 107, 0.6);
      border-radius: 50%;
      text-align: center;
      color: white;
      font-weight: bold;
    }

    .marker-cluster div {
      width: 30px;
      height: 30px;
      margin-top: 5px;
      margin-left: 5px;
      background-color: rgba(255, 107, 107, 0.9);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .restaurant-icon {
      background-color: #ff6b6b;
      border-radius: 50%;
      width: 20px;
      height: 20px;
      border: 3px solid white;
      box-shadow: 0 0 5px rgba(0,0,0,0.3);
      animation: pulse 2s infinite;
    }

    .hotel-icon {
      background-color: #4a6fa5;
      border-radius: 50%;
      width: 20px;
      height: 20px;
      border: 3px solid white;
      box-shadow: 0 0 5px rgba(0,0,0,0.3);
      animation: pulse 2s infinite;
    }

    .user-icon {
      background-color: #6b48ff;
      border-radius: 50%;
      width: 24px;
      height: 24px;
      border: 3px solid white;
      box-shadow: 0 0 5px rgba(0,0,0,0.3);
      animation: pulse 2s infinite;
    }

    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.1); }
      100% { transform: scale(1); }
    }

    .leaflet-popup-content {
      min-width: 200px;
    }

    .popup-content {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .popup-title {
      font-size: 1.2rem;
      font-weight: bold;
      color: var(--primary-color);
      margin-bottom: 5px;
    }

    .popup-address {
      color: #666;
      font-size: 0.9rem;
      margin-bottom: 10px;
    }

    .popup-rating {
      display: flex;
      align-items: center;
      margin-bottom: 8px;
    }

    .popup-type {
      display: inline-block;
      padding: 3px 8px;
      background-color: var(--secondary-color);
      color: white;
      border-radius: 12px;
      font-size: 0.8rem;
      margin-bottom: 10px;
    }

    .popup-footer {
      display: flex;
      justify-content: space-between;
      margin-top: 10px;
    }

    .popup-footer a {
      color: var(--primary-color);
      text-decoration: none;
      font-weight: 500;
    }

    .popup-footer a:hover {
      text-decoration: underline;
    }

    .loading {
      display: none;
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      background-color: rgba(0,0,0,0.7);
      color: white;
      padding: 15px 25px;
      border-radius: 8px;
      z-index: 1001;
    }

    .loading.show {
      display: block;
    }

    .locate-me-btn {
      padding: 8px 15px;
      background-color: var(--primary-color);
      color: white;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 14px;
      transition: all 0.2s ease;
      display: flex;
      align-items: center;
      gap: 5px;
    }

    .locate-me-btn:hover {
      background-color: var(--accent-color);
    }

    @media (max-width: 768px) {
      .content {
        flex-direction: column;
      }
      .list-container, .map-container {
        width: 100%;
      }
      .map-container {
        height: 400px;
      }

    }
    .back-btn {
        padding: 8px 15px;
        background-color: var(--primary-color);
        color: white;
        border-radius: 4px;
        text-decoration: none;
        margin-right: 10px;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 14px;
        }

    .back-btn:hover {
        background-color: var(--accent-color);
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        color: white;
    }

        @media (max-width: 768px) {
    .toggle-container {
            flex-wrap: wrap;
            gap: 10px;
    }
        
    .back-btn {
            order: -1;
            width: 100%;
            justify-content: center;
    }
    .back-btn {
        padding: 8px 15px;
        background-color: var(--primary-color);
        color: white;
        border-radius: 4px;
        text-decoration: none;
        margin-right: 10px;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 14px;
      }

      .back-btn:hover {
        background-color: var(--accent-color);
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        color: white;
      }

      @media (max-width: 768px) {
        .toggle-container {
          flex-wrap: wrap;
          gap: 10px;
        }
        
        .back-btn {
          order: -1;
          width: 100%;
          justify-content: center;
        }
      }
}
  </style>
</head>
<body>
  <div class="container">
  <div class="toggle-container">
    <a href="user_dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    <span>Dark Mode</span>
    <label class="toggle-switch">
      <input type="checkbox" id="dark-mode-toggle">
      <span class="slider"></span>
    </label>
  </div>
    
    <h1><i class="fas fa-utensils"></i> Restaurants & Hotels Near Sona College of Technology</h1>
    
    <div class="search-container">
      <input type="text" id="search-input" placeholder="Search for restaurants or hotels...">
      <button id="search-btn"><i class="fas fa-search"></i> Search</button>
      <button class="locate-me-btn" id="locate-me-btn"><i class="fas fa-location-arrow"></i> Locate Me</button>
    </div>
    
    <div class="filter-buttons">
      <button class="filter-btn active" data-filter="all">All</button>
      <button class="filter-btn" data-filter="restaurant">Restaurants</button>
      <button class="filter-btn" data-filter="hotel">Hotels</button>
      <button class="filter-btn" data-filter="veg">Vegetarian</button>
      <button class="filter-btn" data-filter="nonveg">Non-Vegetarian</button>
    </div>
    
    <div class="content">
      <div class="list-container">
        <div class="place-list" id="place-list">
          <!-- Places will be loaded here dynamically -->
        </div>
      </div>
      
      <div class="map-container">
        <div id="map"></div>
      </div>
    </div>
  </div>

  <div class="loading" id="loading-indicator">
    <i class="fas fa-spinner fa-spin"></i> Loading places...
  </div>

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://unpkg.com/leaflet.locatecontrol@0.76.0/dist/L.Control.Locate.min.js"></script>
  <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
  <script>
    // Sample data for restaurants and hotels near Sona College (11.678136, 78.125112)
    const places = [
      {
        id: 1,
        name: "Sona Residency",
        type: "hotel",
        cuisine: [],
        address: "Trichy Main Road, Salem",
        distance: 0.5,
        rating: 4.2,
        lat: 11.6795,
        lng: 78.1268,
        phone: "+91 427 234 5678",
        amenities: ["AC Rooms", "WiFi", "Restaurant", "Parking"],
        description: "A comfortable hotel with modern amenities, just opposite to Sona College."
      },
      {
        id: 2,
        name: "Pandian Hotel",
        type: "restaurant",
        cuisine: ["veg", "nonveg"],
        address: "Near Sona College, Salem",
        distance: 0.3,
        rating: 4.0,
        lat: 11.6778,
        lng: 78.1245,
        phone: "+91 427 234 1234",
        amenities: ["AC", "Family Friendly", "Takeaway"],
        description: "Popular for its South Indian meals and biryani. Student discounts available."
      },
      {
        id: 3,
        name: "Aryaas",
        type: "restaurant",
        cuisine: ["veg"],
        address: "Trichy Road, Salem",
        distance: 0.7,
        rating: 4.5,
        lat: 11.6802,
        lng: 78.1283,
        phone: "+91 427 234 9999",
        amenities: ["Pure Veg", "AC", "Family Friendly"],
        description: "Famous for its North Indian and South Indian vegetarian cuisine."
      },
      {
        id: 4,
        name: "Hotel Kannappar",
        type: "hotel",
        cuisine: [],
        address: "Trichy Road, Salem",
        distance: 1.2,
        rating: 3.8,
        lat: 11.6821,
        lng: 78.1305,
        phone: "+91 427 234 8888",
        amenities: ["AC Rooms", "Conference Hall", "Restaurant", "Parking"],
        description: "Budget hotel with good facilities for business travelers."
      },
      {
        id: 5,
        name: "Junior Kuppanna",
        type: "restaurant",
        cuisine: ["nonveg"],
        address: "Near Sona College, Salem",
        distance: 0.4,
        rating: 4.3,
        lat: 11.6772,
        lng: 78.1238,
        phone: "+91 427 234 7777",
        amenities: ["Non-Veg", "AC", "Bar"],
        description: "Known for its authentic Chettinad chicken dishes and seafood."
      },
      {
        id: 6,
        name: "Hotel Shevaroys",
        type: "hotel",
        cuisine: [],
        address: "Salem - Yercaud Ghat Road",
        distance: 2.5,
        rating: 4.1,
        lat: 11.6750,
        lng: 78.1400,
        phone: "+91 427 234 6666",
        amenities: ["Luxury", "Swimming Pool", "Spa", "Restaurant"],
        description: "Premium hotel with excellent views of the Shevaroy Hills."
      },
      {
        id: 7,
        name: "Annapoorna",
        type: "restaurant",
        cuisine: ["veg"],
        address: "Trichy Road, Salem",
        distance: 0.8,
        rating: 4.0,
        lat: 11.6798,
        lng: 78.1290,
        phone: "+91 427 234 5555",
        amenities: ["Pure Veg", "AC", "Quick Service"],
        description: "Popular for breakfast and tiffin items. Famous for its idli and dosa varieties."
      }
    ];

    // Initialize the map and other variables
    let map;
    let userMarker;
    let markers = [];
    let markerCluster;
    const sonaCollegeLocation = [11.678136, 78.125112];
    
    // Initialize the map
    function initMap() {
      map = L.map('map').setView(sonaCollegeLocation, 15);
      
      // Add OpenStreetMap tiles with dark/light variants
      const lightLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
      });
      
      const darkLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, &copy; <a href="https://carto.com/attributions">CARTO</a>'
      });
      
      lightLayer.addTo(map);
      
      // Initialize marker cluster group
      markerCluster = L.markerClusterGroup({
        spiderfyOnMaxZoom: true,
        showCoverageOnHover: false,
        zoomToBoundsOnClick: true,
        maxClusterRadius: 60,
        iconCreateFunction: function(cluster) {
          return L.divIcon({
            html: '<div><span>' + cluster.getChildCount() + '</span></div>',
            className: 'marker-cluster',
            iconSize: L.point(40, 40)
          });
        }
      });
      map.addLayer(markerCluster);
      
      // Add marker for Sona College
      L.marker(sonaCollegeLocation, {
        icon: L.divIcon({
          html: '<div style="background-color: #6b48ff; color: white; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; border: 3px solid white;"><i class="fas fa-school"></i></div>',
          className: 'sona-college-icon',
          iconSize: [30, 30]
        })
      })
      .addTo(map)
      .bindPopup("<b>Sona College of Technology</b><br>Your reference location")
      .openPopup();
      
      // Add markers for all places
      places.forEach(place => {
        createPlaceMarker(place);
      });
      
      // Add dark/light mode toggle
      document.getElementById('dark-mode-toggle').addEventListener('change', function() {
        document.body.classList.toggle('dark-mode');
        if (this.checked) {
          map.removeLayer(lightLayer);
          darkLayer.addTo(map);
        } else {
          map.removeLayer(darkLayer);
          lightLayer.addTo(map);
        }
      });
      
      // Locate me button
      document.getElementById('locate-me-btn').addEventListener('click', locateUser);
      
      // Initial render of place cards
      renderPlaces();
    }
    // Back button functionality (alternative to HTML link)
    document.querySelector('.back-btn').addEventListener('click', function(e) {
    e.preventDefault();
    window.location.href = 'user_dashboard.php';
    });
        
    // Create a marker for a place
    function createPlaceMarker(place) {
      const iconClass = place.type === 'hotel' ? 'hotel-icon' : 'restaurant-icon';
      const iconColor = place.type === 'hotel' ? '#4a6fa5' : '#ff6b6b';
      
      const marker = L.circleMarker([place.lat, place.lng], {
        radius: 10,
        fillColor: iconColor,
        color: "#fff",
        weight: 2,
        opacity: 1,
        fillOpacity: 1,
        className: iconClass
      });
      
      const distanceFromCollege = map.distance(sonaCollegeLocation, [place.lat, place.lng]);
      const distanceInfo = `<div class="distance-info">${(distanceFromCollege/1000).toFixed(2)} km from Sona College</div>`;
      
      const popupContent = `
        <div class="popup-content">
          <div class="popup-title">${place.name}</div>
          <div class="popup-type">${place.type === 'restaurant' ? 'Restaurant' : 'Hotel'}</div>
          <div class="popup-address">${place.address}</div>
          <div class="popup-rating">
            <div class="stars">${generateStarsHTML(place.rating)}</div>
            <span>${place.rating.toFixed(1)}</span>
          </div>
          ${distanceInfo}
          <div class="popup-footer">
            <a href="tel:${place.phone}"><i class="fas fa-phone"></i> Call</a>
            <a href="https://www.google.com/maps/dir/?api=1&destination=${place.lat},${place.lng}" target="_blank"><i class="fas fa-directions"></i> Directions</a>
          </div>
        </div>
      `;
      
      marker.bindPopup(popupContent);
      markers[place.id] = marker;
      markerCluster.addLayer(marker);
    }
    
    // Function to generate star rating HTML
    function generateStarsHTML(rating) {
      const fullStars = Math.floor(rating);
      const hasHalfStar = rating % 1 >= 0.5;
      let starsHtml = '';
      
      for (let i = 0; i < 5; i++) {
        if (i < fullStars) {
          starsHtml += '★';
        } else if (i === fullStars && hasHalfStar) {
          starsHtml += '½';
        } else {
          starsHtml += '☆';
        }
      }
      
      return starsHtml;
    }
    
    // Function to render place cards
    function renderPlaces(filter = 'all') {
      const placeList = document.getElementById('place-list');
      placeList.innerHTML = '';
      
      let filteredPlaces = places;
      
      if (filter === 'restaurant') {
        filteredPlaces = places.filter(place => place.type === 'restaurant');
      } else if (filter === 'hotel') {
        filteredPlaces = places.filter(place => place.type === 'hotel');
      } else if (filter === 'veg') {
        filteredPlaces = places.filter(place => place.cuisine.includes('veg'));
      } else if (filter === 'nonveg') {
        filteredPlaces = places.filter(place => place.cuisine.includes('nonveg'));
      }
      
      filteredPlaces.forEach(place => {
        const placeCard = document.createElement('div');
        placeCard.className = 'place-card';
        placeCard.dataset.id = place.id;
        
        // Generate amenities HTML
        const amenitiesHtml = place.amenities.map(amenity => 
          `<span class="amenity">${amenity}</span>`
        ).join('');
        
        placeCard.innerHTML = `
          <h3>${place.name}</h3>
          <p>${place.type === 'restaurant' ? 'Restaurant' : 'Hotel'}</p>
          <div class="rating">
            <span class="stars">${generateStarsHTML(place.rating)}</span>
            <span>${place.rating.toFixed(1)}</span>
          </div>
          <p>${place.address}</p>
          <p class="distance">${(map.distance(sonaCollegeLocation, [place.lat, place.lng])/1000).toFixed(2)} km from Sona College</p>
          <div class="place-details">
            <p><strong>Phone:</strong> ${place.phone}</p>
            <p><strong>Description:</strong> ${place.description}</p>
            <div class="amenities">
              ${amenitiesHtml}
            </div>
            <div class="popup-footer" style="margin-top: 10px;">
              <a href="tel:${place.phone}"><i class="fas fa-phone"></i> Call</a>
              <a href="https://www.google.com/maps/dir/?api=1&destination=${place.lat},${place.lng}" target="_blank"><i class="fas fa-directions"></i> Directions</a>
            </div>
          </div>
        `;
        
        placeList.appendChild(placeCard);
        
        // Add click event to place card
        placeCard.addEventListener('click', () => {
          // Toggle active class
          document.querySelectorAll('.place-card').forEach(card => {
            card.classList.remove('active');
          });
          placeCard.classList.add('active');
          
          // Center map on this place
          map.setView([place.lat, place.lng], 16);
          markers[place.id].openPopup();
        });
      });
    }
    
    // Locate user function
    function locateUser() {
      showLoading(true);
      if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
          (position) => {
            const { latitude, longitude } = position.coords;
            if (!userMarker) {
              userMarker = L.circleMarker([latitude, longitude], {
                radius: 12,
                fillColor: "#6b48ff",
                color: "#fff",
                weight: 2,
                opacity: 1,
                fillOpacity: 1,
                className: 'user-icon'
              }).addTo(map)
              .bindPopup("You are here").openPopup();
            } else {
              userMarker.setLatLng([latitude, longitude]);
            }
            map.setView([latitude, longitude], 16);
            showLoading(false);
          },
          (error) => {
            showLoading(false);
            alert("Unable to retrieve your location: " + error.message);
          },
          { enableHighAccuracy: true }
        );
      } else {
        showLoading(false);
        alert("Geolocation is not supported by this browser.");
      }
    }
    
    // Show/hide loading indicator
    function showLoading(show) {
      document.getElementById('loading-indicator').classList.toggle('show', show);
    }
    
    // Filter buttons functionality
    document.querySelectorAll('.filter-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.filter-btn').forEach(b => {
          b.classList.remove('active');
        });
        btn.classList.add('active');
        renderPlaces(btn.dataset.filter);
      });
    });

    // Back button functionality (alternative to HTML link)
document.querySelector('.back-btn').addEventListener('click', function(e) {
  e.preventDefault();
  window.location.href = 'user_dashboard.php';
});
    
    // Search functionality
    document.getElementById('search-btn').addEventListener('click', () => {
      const searchTerm = document.getElementById('search-input').value.toLowerCase();
      const filteredPlaces = places.filter(place => 
        place.name.toLowerCase().includes(searchTerm) || 
        place.address.toLowerCase().includes(searchTerm) ||
        place.description.toLowerCase().includes(searchTerm)
      );
      
      const placeList = document.getElementById('place-list');
      placeList.innerHTML = '';
      
      if (filteredPlaces.length === 0) {
        placeList.innerHTML = '<div class="place-card"><p>No results found</p></div>';
        return;
      }
      
      filteredPlaces.forEach(place => {
        const placeCard = document.createElement('div');
        placeCard.className = 'place-card';
        placeCard.dataset.id = place.id;
        
        placeCard.innerHTML = `
          <h3>${place.name}</h3>
          <p>${place.type === 'restaurant' ? 'Restaurant' : 'Hotel'}</p>
          <div class="rating">
            <span class="stars">${generateStarsHTML(place.rating)}</span>
            <span>${place.rating.toFixed(1)}</span>
          </div>
          <p>${place.address}</p>
          <p class="distance">${(map.distance(sonaCollegeLocation, [place.lat, place.lng])/1000).toFixed(2)} km from Sona College</p>
        `;
        
        placeList.appendChild(placeCard);
        
        placeCard.addEventListener('click', () => {
          map.setView([place.lat, place.lng], 16);
          markers[place.id].openPopup();
        });
      });
    });
    
    // Initialize the map when the page loads
    window.onload = initMap;
  </script>
</body>
</html>
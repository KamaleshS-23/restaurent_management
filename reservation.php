<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Fetch user data from database
$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found");
}

// Sona College coordinates
$sonaCollegeLat = 11.678136;
$sonaCollegeLng = 78.125112;

// Handle form submission
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate input
        $required = ['name', 'email', 'phone', 'date', 'time', 'guests', 'restaurant'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields");
            }
        }

        // Sanitize input
        $name = htmlspecialchars($_POST['name']);
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        $phone = htmlspecialchars($_POST['phone']);
        $date = $_POST['date'];
        $time = $_POST['time'];
        $guests = (int)$_POST['guests'];
        $restaurantId = (int)$_POST['restaurant'];
        $specialRequests = isset($_POST['special']) ? htmlspecialchars($_POST['special']) : '';
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Please enter a valid email address");
        }
        
        // Validate date (must be today or in the future)
        $today = new DateTime();
        $reservationDate = new DateTime($date);
        if ($reservationDate < $today) {
            throw new Exception("Reservation date must be today or in the future");
        }
        
        // Validate guests (1-20)
        if ($guests < 1 || $guests > 20) {
            throw new Exception("Number of guests must be between 1 and 20");
        }
        
        // Combine date and time
        $reservationDateTime = $date . ' ' . $time . ':00';
        
        // Find an available table in the selected restaurant
        $stmt = $pdo->prepare("
            SELECT t.id 
            FROM tables t
            WHERE t.restaurant_id = ?
            AND t.capacity >= ? 
            AND t.id NOT IN (
                SELECT r.table_id 
                FROM reservations r 
                WHERE r.reservation_time = ? 
                AND r.status != 'cancelled'
            )
            LIMIT 1
        ");
        $stmt->execute([$restaurantId, $guests, $reservationDateTime]);
        $table = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$table) {
            throw new Exception("No available tables for the selected date/time. Please try a different time.");
        }
        
        // Create reservation
        $stmt = $pdo->prepare("
            INSERT INTO reservations (
                user_id, 
                table_id, 
                restaurant_id,
                reservation_time, 
                party_size, 
                special_requests, 
                status
            ) VALUES (?, ?, ?, ?, ?, ?, 'confirmed')
        ");
        $stmt->execute([
            $userId,
            $table['id'],
            $restaurantId,
            $reservationDateTime,
            $guests,
            $specialRequests
        ]);
        
        $reservationId = $pdo->lastInsertId();
        
        // Get restaurant name for notification
        $stmt = $pdo->prepare("SELECT name FROM restaurants WHERE id = ?");
        $stmt->execute([$restaurantId]);
        $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
        $restaurantName = $restaurant ? $restaurant['name'] : 'the restaurant';
        
        // Create notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (
                user_id, 
                title, 
                message, 
                type, 
                related_id
            ) VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $userId,
            'Reservation Confirmed',
            "Your table for {$guests} at {$restaurantName} on " . date('M j, Y', strtotime($date)) . " at " . date('g:i A', strtotime($time)) . " has been confirmed.",
            'reservation',
            $reservationId
        ]);
        
        $success = "Your reservation at {$restaurantName} has been confirmed! We've sent a confirmation to your email.";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get nearby restaurants (within 5km of Sona College)
try {
    $stmt = $pdo->prepare("
        SELECT r.*, 
               (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * 
                cos(radians(longitude) - radians(?)) + sin(radians(?)) * 
                sin(radians(latitude)))) AS distance
        FROM restaurants r
        HAVING distance < 5  -- Within 5km radius of Sona College
        ORDER BY distance ASC
        LIMIT 10
    ");
    
    $stmt->execute([$sonaCollegeLat, $sonaCollegeLng, $sonaCollegeLat]);
    $nearbyRestaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($nearbyRestaurants)) {
        // Fallback to all restaurants if none nearby
        $nearbyRestaurants = $pdo->query("SELECT *, 0 as distance FROM restaurants LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $nearbyRestaurants = [];
    $error = "Error fetching restaurants: " . $e->getMessage();
}

// Sample restaurants if none in database (for demo purposes)
if (empty($nearbyRestaurants)) {
    $nearbyRestaurants = [
        [
            'id' => 1,
            'name' => 'Sona College Canteen',
            'address' => 'Sona College of Technology, Salem',
            'phone' => '+91 9876543210',
            'email' => 'sonacanteen@example.com',
            'opening_hours' => 'Mon-Sat: 8:00 AM - 8:00 PM',
            'capacity' => '50 seats',
            'latitude' => 11.678136,
            'longitude' => 78.125112,
            'distance' => 0
        ],
        [
            'id' => 2,
            'name' => 'Hotel Kannappa',
            'address' => 'Salem Bye Pass Road, Salem',
            'phone' => '+91 9876543211',
            'email' => 'kannappa@example.com',
            'opening_hours' => 'Daily: 6:00 AM - 11:00 PM',
            'capacity' => '100 seats',
            'latitude' => 11.675000,
            'longitude' => 78.130000,
            'distance' => 0.5
        ],
        [
            'id' => 3,
            'name' => 'Aryaas Vegetarian Restaurant',
            'address' => 'Fort Main Road, Salem',
            'phone' => '+91 9876543212',
            'email' => 'aryaas@example.com',
            'opening_hours' => 'Daily: 11:00 AM - 11:00 PM',
            'capacity' => '80 seats',
            'latitude' => 11.680000,
            'longitude' => 78.120000,
            'distance' => 0.6
        ],
        [
            'id' => 4,
            'name' => 'Ponnusamy Hotel',
            'address' => 'Five Roads, Salem',
            'phone' => '+91 9876543213',
            'email' => 'ponnusamy@example.com',
            'opening_hours' => 'Daily: 6:00 AM - 10:30 PM',
            'capacity' => '120 seats',
            'latitude' => 11.670000,
            'longitude' => 78.125000,
            'distance' => 0.9
        ]
    ];
}

// Get user's upcoming reservations
// Modify your reservations query to handle potential errors
try {
    $reservations = $pdo->prepare("
        SELECT r.*, t.table_number, t.capacity, res.name as restaurant_name
        FROM reservations r
        JOIN table t ON r.table_id = t.id
        JOIN restaurants res ON r.restaurant_id = res.id
        WHERE r.user_id = ? 
        AND r.reservation_time >= NOW()
        AND r.status != 'cancelled'
        ORDER BY r.reservation_time ASC
    ");
    $reservations->execute([$userId]);
    $reservations = $reservations->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $reservations = [];
    // Only show error if in development mode
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE) {
        $error = "Error fetching reservations: " . $e->getMessage();
    } else {
        $error = "Error fetching reservations. Please try again later.";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Table Reservation | Foodie AI</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <style>
        /* Previous CSS styles remain the same */
        
        /* Base Styles */
:root {
    --primary: #e67e22;
    --primary-dark: #d35400;
    --secondary: #2c3e50;
    --light: #ecf0f1;
    --dark: #34495e;
    --success: #27ae60;
    --danger: #e74c3c;
    --warning: #f39c12;
    --info: #3498db;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    line-height: 1.6;
    color: #333;
    background-color: #f5f5f5;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

/* Header Styles */
.header {
    text-align: center;
    margin-bottom: 30px;
    padding: 20px 0;
}

.header h1 {
    font-size: 2.5rem;
    color: var(--secondary);
    margin-bottom: 10px;
}

.header p {
    color: #666;
    font-size: 1.1rem;
}

/* Alert Messages */
.alert {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 8px;
    font-weight: 500;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* Reservation Container */
.reservation-container {
    display: flex;
    gap: 30px;
    margin-bottom: 40px;
}

.booking-form {
    flex: 2;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.restaurant-info {
    flex: 1;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.form-title, .info-title, .reservations-title {
    font-size: 1.5rem;
    color: var(--secondary);
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid var(--light);
}

/* Form Styles */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: var(--dark);
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 16px;
    transition: all 0.3s;
    font-family: 'Poppins', sans-serif;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(230, 126, 34, 0.2);
}

textarea.form-control {
    min-height: 100px;
    resize: vertical;
}

/* Button Styles */
.btn {
    display: inline-block;
    padding: 12px 25px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    text-align: center;
    width: 100%;
}

.btn:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
}

.btn-secondary {
    background: var(--secondary);
}

.btn-secondary:hover {
    background: #1a252f;
}

.btn-danger {
    background: var(--danger);
}

.btn-danger:hover {
    background: #c0392b;
}

.btn-sm {
    padding: 8px 15px;
    font-size: 14px;
}

/* Restaurant Info Styles */
.info-item {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.info-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.info-icon {
    width: 40px;
    height: 40px;
    background: var(--light);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
    font-size: 18px;
}

.info-text h4 {
    font-size: 1.1rem;
    color: var(--secondary);
    margin-bottom: 5px;
}

.info-text p {
    color: #666;
    font-size: 0.9rem;
}

.map-container {
    margin-top: 20px;
}

/* Reservations List */
.reservations-list {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.no-reservations {
    text-align: center;
    padding: 30px;
    color: #666;
}

.reservation-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    margin-bottom: 15px;
    background: #f9f9f9;
    border-radius: 8px;
    transition: all 0.3s;
}

.reservation-card:hover {
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.reservation-info h3 {
    font-size: 1.1rem;
    color: var(--secondary);
    margin-bottom: 8px;
}

.reservation-info p {
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 5px;
}

.reservation-actions {
    display: flex;
    gap: 10px;
}

/* Modal Styles */
.confirmation-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    padding: 30px;
    border-radius: 10px;
    text-align: center;
    max-width: 500px;
    width: 90%;
    box-shadow: 0 5px 30px rgba(0, 0, 0, 0.3);
}

.modal-icon {
    font-size: 60px;
    color: var(--success);
    margin-bottom: 20px;
}

.modal-title {
    font-size: 1.8rem;
    color: var(--secondary);
    margin-bottom: 15px;
}

.modal-text {
    color: #666;
    margin-bottom: 25px;
    line-height: 1.6;
}

.modal-btn {
    padding: 12px 30px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
}

.modal-btn:hover {
    background: var(--primary-dark);
}

/* Responsive Styles */
@media (max-width: 768px) {
    .reservation-container {
        flex-direction: column;
    }
    
    .reservation-card {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .reservation-actions {
        margin-top: 15px;
        width: 100%;
    }
    
    .reservation-actions .btn {
        width: 100%;
    }
}

/* Map Styles */
#map, #infoMap {
    height: 250px;
    border-radius: 8px;
    margin-bottom: 15px;
}

/* Location Picker Styles */
.location-container {
    margin-bottom: 20px;
}

.location-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.location-title {
    font-size: 1.1rem;
    color: var(--secondary);
}

.btn-location {
    padding: 8px 15px;
    background: var(--secondary);
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-location:hover {
    background: #1a252f;
}

.location-message {
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 15px;
}

/* Restaurant Select Styles */
.restaurant-select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 16px;
    transition: all 0.3s;
    font-family: 'Poppins', sans-serif;
    margin-bottom: 20px;
}

.restaurant-select:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(230, 126, 34, 0.2);
}

.restaurant-details {
    display: none;
    padding: 15px;
    background: #f9f9f9;
    border-radius: 8px;
    margin-bottom: 20px;
}

.restaurant-details h4 {
    margin-bottom: 10px;
    color: var(--secondary);
}

.restaurant-details p {
    margin-bottom: 5px;
    color: #666;
}

/* Custom Marker Styles */
.sona-marker {
    background-color: #3498db;
    color: white;
    padding: 5px 10px;
    border-radius: 4px;
    font-weight: bold;
}

/* Date and Time Input Styles */
input[type="date"], input[type="time"] {
    appearance: none;
    -webkit-appearance: none;
}

/* Spinner for loading state */
.fa-spinner {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Table Reservation</h1>
            <p>Book your table in advance for a seamless dining experience near Sona College</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="reservation-container">
            <div class="booking-form">
                <h2 class="form-title">Book Your Table</h2>
                <form id="reservationForm" method="POST">
                    <div class="location-container">
                        <div class="location-header">
                            <h3 class="location-title">Restaurants Near Sona College</h3>
                            <button type="button" class="btn-location" id="getLocation">
                                <i class="fas fa-location-arrow"></i> Use My Location
                            </button>
                        </div>
                        
                        <div id="map"></div>
                        <p class="location-message" id="locationMessage">
                            Showing restaurants within 5km of Sona College (11.678136, 78.125112)
                        </p>
                        
                        <select id="restaurant" name="restaurant" class="restaurant-select" required>
                            <option value="">Select a restaurant</option>
                            <?php foreach ($nearbyRestaurants as $restaurant): ?>
                                <option value="<?php echo $restaurant['id']; ?>" 
                                        data-lat="<?php echo $restaurant['latitude']; ?>"
                                        data-lng="<?php echo $restaurant['longitude']; ?>"
                                        data-hours="<?php echo htmlspecialchars($restaurant['opening_hours']); ?>"
                                        data-phone="<?php echo htmlspecialchars($restaurant['phone']); ?>"
                                        data-address="<?php echo htmlspecialchars($restaurant['address']); ?>">
                                    <?php echo htmlspecialchars($restaurant['name']); ?>
                                    (<?php echo number_format($restaurant['distance'], 2); ?> km)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <div id="restaurantDetails" class="restaurant-details">
                            <h4 id="restaurantName"></h4>
                            <p id="restaurantAddress"></p>
                            <p id="restaurantPhone"></p>
                            <p id="restaurantHours"></p>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" class="form-control" required value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-control" required value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="date">Date</label>
                        <input type="date" id="date" name="date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="time">Time</label>
                        <input type="time" id="time" name="time" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="guests">Number of Guests</label>
                        <select id="guests" name="guests" class="form-control" required>
                            <option value="">Select</option>
                            <option value="1">1 Person</option>
                            <option value="2">2 People</option>
                            <option value="3">3 People</option>
                            <option value="4">4 People</option>
                            <option value="5">5 People</option>
                            <option value="6">6 People</option>
                            <option value="7">7+ People</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="special">Special Requests (Optional)</label>
                        <textarea id="special" name="special" class="form-control" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn">Book Table</button>
                </form>
            </div>

            <div class="restaurant-info">
                <h2 class="info-title">Popular Near Sona College</h2>
                
                <?php foreach (array_slice($nearbyRestaurants, 0, 4) as $restaurant): ?>
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div class="info-text">
                            <h4><?php echo htmlspecialchars($restaurant['name']); ?></h4>
                            <p><?php echo htmlspecialchars($restaurant['address']); ?></p>
                            <p><?php echo number_format($restaurant['distance'], 2); ?> km from Sona College</p>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div class="map-container">
                    <div id="infoMap" style="height: 250px;"></div>
                </div>
            </div>
        </div>

        <div class="reservations-list">
            <h2 class="reservations-title">Your Upcoming Reservations</h2>
            
            <?php if (empty($reservations)): ?>
                <div class="no-reservations">
                    <p>You don't have any upcoming reservations.</p>
                </div>
            <?php else: ?>
                <?php foreach ($reservations as $reservation): ?>
                    <div class="reservation-card">
                        <div class="reservation-info">
                            <h3><?php echo htmlspecialchars($reservation['restaurant_name']); ?> - Table #<?php echo $reservation['table_number']; ?> (<?php echo $reservation['capacity']; ?> seats)</h3>
                            <p>
                                <?php echo date('l, F j, Y', strtotime($reservation['reservation_time'])); ?> at 
                                <?php echo date('g:i A', strtotime($reservation['reservation_time'])); ?>
                            </p>
                            <p><?php echo $reservation['party_size']; ?> person(s) • <?php echo ucfirst($reservation['status']); ?></p>
                            <?php if ($reservation['special_requests']): ?>
                                <p><strong>Special Requests:</strong> <?php echo htmlspecialchars($reservation['special_requests']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="reservation-actions">
                            <button class="btn btn-secondary btn-sm">Modify</button>
                            <button class="btn btn-danger btn-sm">Cancel</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="confirmation-modal" id="confirmationModal">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2 class="modal-title">Reservation Confirmed!</h2>
            <p class="modal-text" id="confirmationText">Your table has been successfully booked. We've sent a confirmation to your email.</p>
            <button class="modal-btn" id="closeModal">Done</button>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const reservationForm = document.getElementById('reservationForm');
            const confirmationModal = document.getElementById('confirmationModal');
            const closeModal = document.getElementById('closeModal');
            const confirmationText = document.getElementById('confirmationText');
            const getLocationBtn = document.getElementById('getLocation');
            const locationMessage = document.getElementById('locationMessage');
            const restaurantSelect = document.getElementById('restaurant');
            const restaurantDetails = document.getElementById('restaurantDetails');
            const restaurantName = document.getElementById('restaurantName');
            const restaurantAddress = document.getElementById('restaurantAddress');
            const restaurantPhone = document.getElementById('restaurantPhone');
            const restaurantHours = document.getElementById('restaurantHours');
            
            // Sona College coordinates
            const sonaCollegeLocation = [11.678136, 78.125112];
            
            // Initialize maps
            let map, infoMap;
            let userLat = sonaCollegeLocation[0];
            let userLng = sonaCollegeLocation[1];
            let userMarker, restaurantMarkers = [];
            let sonaCollegeMarker;
            
            // Initialize main map
            function initMap() {
                map = L.map('map').setView([userLat, userLng], 14);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);
                
                // Add marker for Sona College
                sonaCollegeMarker = L.marker(sonaCollegeLocation, {
                    icon: L.divIcon({
                        className: 'sona-marker',
                        html: '<i class="fas fa-university"></i> Sona College',
                        iconSize: [150, 30],
                        iconAnchor: [75, 15]
                    })
                }).addTo(map).bindPopup("<strong>Sona College of Technology</strong><br>Salem, Tamil Nadu");
                
                // Add circle around Sona College (5km radius)
                L.circle(sonaCollegeLocation, {
                    color: '#3498db',
                    fillColor: '#2980b9',
                    fillOpacity: 0.2,
                    radius: 5000 // 5km radius
                }).addTo(map);
                
                // Add markers for nearby restaurants
                updateRestaurantMarkers();
            }
            
            // Initialize info map
            function initInfoMap() {
                infoMap = L.map('infoMap').setView(sonaCollegeLocation, 14);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(infoMap);
                
                // Add marker for Sona College
                L.marker(sonaCollegeLocation, {
                    icon: L.divIcon({
                        className: 'sona-marker',
                        html: '<i class="fas fa-university"></i>',
                        iconSize: [30, 30],
                        iconAnchor: [15, 30]
                    })
                }).addTo(infoMap).bindPopup("Sona College");
                
                // Add circle around Sona College (5km radius)
                L.circle(sonaCollegeLocation, {
                    color: '#3498db',
                    fillColor: '#2980b9',
                    fillOpacity: 0.2,
                    radius: 5000 // 5km radius
                }).addTo(infoMap);
                
                // Add markers for nearby restaurants
                Array.from(restaurantSelect.options).forEach(option => {
                    if (option.value && option.dataset.lat && option.dataset.lng) {
                        L.marker([option.dataset.lat, option.dataset.lng], {
                            icon: L.divIcon({
                                className: 'restaurant-marker',
                                html: '<i class="fas fa-utensils"></i>',
                                iconSize: [24, 24],
                                iconAnchor: [12, 24]
                            })
                        }).addTo(infoMap).bindPopup(option.text.split('(')[0].trim());
                    }
                });
            }
            
            // Update restaurant markers on the map
            function updateRestaurantMarkers() {
                // Clear existing markers
                restaurantMarkers.forEach(marker => map.removeLayer(marker));
                restaurantMarkers = [];
                
                // Add new markers for each restaurant option
                Array.from(restaurantSelect.options).forEach(option => {
                    if (option.value && option.dataset.lat && option.dataset.lng) {
                        const marker = L.marker([option.dataset.lat, option.dataset.lng], {
                            icon: L.divIcon({
                                className: 'restaurant-marker',
                                html: '<i class="fas fa-utensils" style="color: #27ae60; font-size: 24px;"></i>',
                                iconSize: [24, 24],
                                iconAnchor: [12, 24]
                            })
                        }).addTo(map).bindPopup(option.text.split('(')[0].trim());
                        
                        restaurantMarkers.push(marker);
                    }
                });
            }
            
            // Get user's current location
            function getUserLocation() {
                if (navigator.geolocation) {
                    getLocationBtn.disabled = true;
                    getLocationBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Detecting Location...';
                    locationMessage.textContent = 'Detecting your location...';
                    
                    navigator.geolocation.getCurrentPosition(
                        function(position) {
                            userLat = position.coords.latitude;
                            userLng = position.coords.longitude;
                            
                            // Update message
                            locationMessage.innerHTML = `Showing restaurants near your current location (<a href="https://maps.google.com/?q=${userLat},${userLng}" target="_blank">view on map</a>)`;
                            
                            getLocationBtn.style.display = 'none';
                            
                            // Calculate distance from Sona College
                            const distanceFromSona = calculateDistance(
                                userLat, userLng, 
                                sonaCollegeLocation[0], sonaCollegeLocation[1]
                            );
                            
                            if (distanceFromSona > 10) { // 10km radius
                                locationMessage.innerHTML += `<br><em>You're ${distanceFromSona.toFixed(1)} km from Sona College. Showing restaurants near Sona College.</em>`;
                            }
                        },
                        function(error) {
                            console.error("Error getting location:", error);
                            locationMessage.textContent = 'Could not detect your location. Showing restaurants near Sona College.';
                            getLocationBtn.innerHTML = '<i class="fas fa-location-arrow"></i> Try Again';
                            getLocationBtn.disabled = false;
                        }
                    );
                } else {
                    locationMessage.textContent = 'Geolocation is not supported by your browser. Showing restaurants near Sona College.';
                    getLocationBtn.style.display = 'none';
                }
            }
            
            // Calculate distance between two coordinates in km
            function calculateDistance(lat1, lon1, lat2, lon2) {
                const R = 6371; // Radius of the earth in km
                const dLat = deg2rad(lat2 - lat1);
                const dLon = deg2rad(lon2 - lon1);
                const a = 
                    Math.sin(dLat/2) * Math.sin(dLat/2) +
                    Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) * 
                    Math.sin(dLon/2) * Math.sin(dLon/2);
                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
                return R * c;
            }
            
            function deg2rad(deg) {
                return deg * (Math.PI/180);
            }
            
            // Set minimum date to today
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('date').min = today;
            
            // Initialize maps
            initMap();
            initInfoMap();
            
            // Event listeners
            getLocationBtn.addEventListener('click', getUserLocation);
            
            // Show restaurant details when selected
            restaurantSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                
                if (selectedOption.value) {
                    restaurantName.textContent = selectedOption.text.split('(')[0].trim();
                    restaurantAddress.textContent = selectedOption.dataset.address;
                    restaurantPhone.textContent = 'Phone: ' + selectedOption.dataset.phone;
                    restaurantHours.textContent = 'Hours: ' + selectedOption.dataset.hours;
                    restaurantDetails.style.display = 'block';
                    
                    // Center map on selected restaurant
                    if (selectedOption.dataset.lat && selectedOption.dataset.lng) {
                        map.setView([selectedOption.dataset.lat, selectedOption.dataset.lng], 15);
                    }
                } else {
                    restaurantDetails.style.display = 'none';
                }
            });
            
            // Form submission
            reservationForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Get form values
                const name = document.getElementById('name').value;
                const restaurant = restaurantSelect.options[restaurantSelect.selectedIndex].text.split('(')[0].trim();
                const date = document.getElementById('date').value;
                const time = document.getElementById('time').value;
                
                // Format date
                const formattedDate = new Date(date).toLocaleDateString('en-US', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
                
                // Update confirmation text
                confirmationText.innerHTML = `
                    Thank you, <strong>${name}</strong>!<br><br>
                    Your table at <strong>${restaurant}</strong> is reserved for <strong>${formattedDate}</strong> at <strong>${time}</strong>.<br><br>
                    We've sent a confirmation to your email.
                `;
                
                // Show confirmation modal
                confirmationModal.style.display = 'flex';
                
                // Submit the form
                this.submit();
            });
            
            // Close modal
            closeModal.addEventListener('click', function() {
                confirmationModal.style.display = 'none';
            });
            
            // Close modal when clicking outside
            confirmationModal.addEventListener('click', function(e) {
                if (e.target === confirmationModal) {
                    confirmationModal.style.display = 'none';
                }
            });
            
            // Show details for the first restaurant by default
            if (restaurantSelect.options.length > 1) {
                restaurantSelect.selectedIndex = 1;
                restaurantSelect.dispatchEvent(new Event('change'));
            }
        });
    </script>
</body>
</html>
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

// Get user statistics
try {
    // Check if reservations table exists and has the correct column name
    // First try with 'reservation_date', if that fails try with 'date' or 'reservation_time'
    try {
        $reservationCount = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE user_id = ? AND reservation_date >= CURDATE()");
        $reservationCount->execute([$userId]);
        $reservationCount = $reservationCount->fetchColumn();
    } catch (PDOException $e) {
        // Try with different column names
        try {
            $reservationCount = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE user_id = ? AND date >= CURDATE()");
            $reservationCount->execute([$userId]);
            $reservationCount = $reservationCount->fetchColumn();
        } catch (PDOException $e) {
            try {
                $reservationCount = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE user_id = ? AND reservation_time >= CURDATE()");
                $reservationCount->execute([$userId]);
                $reservationCount = $reservationCount->fetchColumn();
            } catch (PDOException $e) {
                // If all fail, just count all reservations for the user
                $reservationCount = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE user_id = ?");
                $reservationCount->execute([$userId]);
                $reservationCount = $reservationCount->fetchColumn();
            }
        }
    }

    $favoriteCount = $pdo->prepare("SELECT COUNT(*) FROM user_favorites WHERE user_id = ?");
    $favoriteCount->execute([$userId]);
    $favoriteCount = $favoriteCount->fetchColumn();

    $offerCount = $pdo->prepare("SELECT COUNT(*) FROM offers WHERE end_date >= CURDATE()");
    $offerCount->execute();
    $offerCount = $offerCount->fetchColumn();

    // Get menu item count
    $menuCount = $pdo->query("SELECT COUNT(*) FROM menu_items")->fetchColumn();

    // Get recent activities
    $activities = $pdo->prepare("
        (SELECT 'favorite' AS type, m.name, uf.created_at 
         FROM user_favorites uf 
         JOIN menu_items m ON uf.menu_item_id = m.id 
         WHERE uf.user_id = ? 
         ORDER BY uf.created_at DESC LIMIT 1)
        UNION
        (SELECT 'reservation' AS type, CONCAT('Table for ', party_size) AS name, created_at 
         FROM reservations 
         WHERE user_id = ? 
         ORDER BY created_at DESC LIMIT 1)
        UNION
        (SELECT 'offer' AS type, description AS name, created_at 
         FROM offers 
         WHERE end_date >= CURDATE() 
         ORDER BY created_at DESC LIMIT 1)
    ");
    $activities->execute([$userId, $userId]);
    $activities = $activities->fetchAll(PDO::FETCH_ASSOC);

    // Get recommended dishes
    $recommendedDishes = $pdo->query("
        SELECT * FROM menu_items 
        WHERE is_featured = 1 
        ORDER BY RAND() 
        LIMIT 3
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Get current best offer
    $currentOffer = $pdo->query("
        SELECT * FROM offers 
        WHERE end_date >= CURDATE() 
        ORDER BY discount_percent DESC 
        LIMIT 1
    ")->fetch(PDO::FETCH_ASSOC);

    // Get unread notifications count
    $notificationCount = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $notificationCount->execute([$userId]);
    $notificationCount = $notificationCount->fetchColumn();

} catch (PDOException $e) {
    // Handle database errors gracefully
    die("Database error: " . $e->getMessage());
}

function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GourmetHub - <?php echo htmlspecialchars($user['name']); ?>'s Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #ff6b6b;
            --secondary: #ff9e9e;
            --dark: #333;
            --light: #f8f9fa;
            --success: #40c057;
            --warning: #fcc419;
            --info: #15aabf;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f5f5f5;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, var(--dark), #444);
            color: white;
            padding: 20px 0;
            transition: all 0.3s;
            height: 100vh;
            position: fixed;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
        }

        .sidebar-header h3 {
            font-size: 18px;
            font-weight: 600;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            margin: 5px 0;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .menu-item:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 3px solid var(--primary);
        }

        .menu-item.active {
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 3px solid var(--primary);
        }

        .menu-item i {
            margin-right: 10px;
            font-size: 18px;
            color: var(--primary);
        }

        .menu-item span {
            font-size: 15px;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 20px;
            transition: all 0.3s;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .header h1 {
            color: var(--dark);
            font-size: 24px;
        }

        .user-actions {
            display: flex;
            align-items: center;
        }

        .notification-bell, .ai-chat-btn {
            position: relative;
            margin-left: 20px;
            cursor: pointer;
        }

        .notification-bell i, .ai-chat-btn i {
            font-size: 20px;
            color: var(--dark);
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--primary);
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
        }

        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .card-icon.profile {
            background: linear-gradient(45deg, #845ec2, #d65db1);
        }

        .card-icon.menu {
            background: linear-gradient(45deg, #ff6b6b, #ff9e9e);
        }

        .card-icon.reservation {
            background: linear-gradient(45deg, #2ed573, #7bed9f);
        }

        .card-icon.offers {
            background: linear-gradient(45deg, #ffa502, #ffbe76);
        }

        .card h3 {
            font-size: 14px;
            color: #777;
            font-weight: 500;
        }

        .card h2 {
            font-size: 24px;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .card p {
            font-size: 12px;
            color: #999;
        }

        /* Content Area */
        .content-area {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            min-height: 500px;
        }

        /* AI Chatbot */
        .chatbot-container {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }

        .chatbot-btn {
            width: 60px;
            height: 60px;
            background: linear-gradient(45deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            cursor: pointer;
            box-shadow: 0 5px 20px rgba(255, 107, 107, 0.4);
            transition: all 0.3s;
        }

        .chatbot-btn:hover {
            transform: scale(1.1);
        }

        .chatbot-window {
            position: absolute;
            bottom: 80px;
            right: 0;
            width: 350px;
            height: 500px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            display: none;
            flex-direction: column;
        }

        .chatbot-window.active {
            display: flex;
        }

        .chatbot-header {
            background: linear-gradient(45deg, var(--primary), var(--secondary));
            color: white;
            padding: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chatbot-header h3 {
            font-size: 16px;
        }

        .chatbot-close {
            cursor: pointer;
        }

        .chatbot-messages {
            flex: 1;
            padding: 15px;
            overflow-y: auto;
            background: #f9f9f9;
        }

        .message {
            margin-bottom: 15px;
            max-width: 80%;
            padding: 10px 15px;
            border-radius: 15px;
            font-size: 14px;
        }

        .bot-message {
            background: white;
            border-top-left-radius: 5px;
            align-self: flex-start;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .user-message {
            background: linear-gradient(45deg, var(--primary), var(--secondary));
            color: white;
            border-top-right-radius: 5px;
            align-self: flex-end;
        }

        .chatbot-input {
            display: flex;
            padding: 15px;
            background: white;
            border-top: 1px solid #eee;
        }

        .chatbot-input input {
            flex: 1;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 30px;
            outline: none;
        }

        .chatbot-input button {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            margin-left: 10px;
            cursor: pointer;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
                overflow: hidden;
            }
            .sidebar-header h3, .menu-item span {
                display: none;
            }
            .menu-item {
                justify-content: center;
            }
            .menu-item i {
                margin-right: 0;
                font-size: 20px;
            }
            .main-content {
                margin-left: 80px;
            }
        }

        @media (max-width: 768px) {
            .dashboard-cards {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 576px) {
            .dashboard-cards {
                grid-template-columns: 1fr;
            }
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                z-index: 1000;
                height: 100vh;
            }
            .sidebar.active {
                transform: translateX(0);
                width: 250px;
            }
            .sidebar.active .sidebar-header h3, 
            .sidebar.active .menu-item span {
                display: block;
            }
            .sidebar.active .menu-item {
                justify-content: flex-start;
            }
            .sidebar.active .menu-item i {
                margin-right: 10px;
            }
            .main-content {
                margin-left: 0;
            }
            .menu-toggle {
                display: block !important;
            }
            .chatbot-window {
                width: 100%;
                right: -20px;
            }
        }

        .menu-toggle {
            display: none;
            font-size: 20px;
            cursor: pointer;
            margin-right: 15px;
        }

        /* Loading Animation */
        .loading {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 300px;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid rgba(0, 0, 0, 0.1);
            border-left-color: var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="<?php echo htmlspecialchars($user['avatar'] ?? 'https://via.placeholder.com/40'); ?>" alt="User">
            <h3><?php echo htmlspecialchars($user['name']); ?></h3>
        </div>
        <div class="sidebar-menu">
            <div class="menu-item active" data-page="dashboard">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </div>
            <div class="menu-item" data-page="profile">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </div>
            <div class="menu-item" data-page="menu">
                <i class="fas fa-utensils"></i>
                <span>Food Menu</span>
            </div>
            <div class="menu-item" data-page="restaurants">
                <i class="fas fa-store"></i>
                <span>Restaurants & Map</span>
            </div>
            <div class="menu-item" data-page="recipes">
                <i class="fas fa-book-open"></i>
                <span>Food Recipes</span>
            </div>
            <div class="menu-item" data-page="add_recipe">
                <i class="fas fa-plus-circle"></i>
                <span>Add Recipe</span>
            </div>
            <div class="menu-item" data-page="reservation">
                <i class="fas fa-calendar-alt"></i>
                <span>Table Reservation</span>
            </div>
            <div class="menu-item" data-page="offers">
                <i class="fas fa-tag"></i>
                <span>Discounts & Offers</span>
            </div>
            <div class="menu-item" data-page="settings">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </div>
            <div class="menu-item" data-page="logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <div class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </div>
            <h1 id="pageTitle">Dashboard</h1>
            <div class="user-actions">
                <div class="notification-bell">
                    <i class="fas fa-bell"></i>
                    <?php if ($notificationCount > 0): ?>
                        <span class="notification-badge"><?php echo $notificationCount; ?></span>
                    <?php endif; ?>
                </div>
                <div class="ai-chat-btn" id="chatBtn">
                    <i class="fas fa-robot"></i>
                </div>
            </div>
        </div>

        <!-- Dashboard Content -->
        <div id="dashboardContent">
            <div class="dashboard-cards">
                <div class="card" id="profileCard">
                    <div class="card-header">
                        <div>
                            <h3>Profile</h3>
                            <h2><?php echo htmlspecialchars($user['name']); ?></h2>
                        </div>
                        <div class="card-icon profile">
                            <i class="fas fa-user"></i>
                        </div>
                    </div>
                    <p>Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></p>
                </div>
                <div class="card" id="menuCard">
                    <div class="card-header">
                        <div>
                            <h3>Food Menu</h3>
                            <h2><?php echo $menuCount; ?>+ Items</h2>
                        </div>
                        <div class="card-icon menu">
                            <i class="fas fa-utensils"></i>
                        </div>
                    </div>
                    <p>Explore our delicious food menu</p>
                </div>
                <div class="card" id="reservationCard">
                    <div class="card-header">
                        <div>
                            <h3>Reservations</h3>
                            <h2><?php echo $reservationCount; ?> Active</h2>
                        </div>
                        <div class="card-icon reservation">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                    <p>Manage your table reservations</p>
                </div>
                <div class="card" id="offersCard">
                    <div class="card-header">
                        <div>
                            <h3>Offers</h3>
                            <h2><?php echo $offerCount; ?> Active</h2>
                        </div>
                        <div class="card-icon offers">
                            <i class="fas fa-tag"></i>
                        </div>
                    </div>
                    <p>Check out our current discounts</p>
                </div>
            </div>

            <div class="content-area">
                <h2 style="margin-bottom: 20px;">Welcome back, <?php echo htmlspecialchars($user['name']); ?>!</h2>
                <p style="color: #777; margin-bottom: 30px;">Here's what's happening with your restaurant experience today.</p>
                
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 30px;">
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 10px;">
                        <h3 style="margin-bottom: 15px; color: var(--dark);">Recent Activity</h3>
                        <?php foreach ($activities as $activity): ?>
                            <?php 
                            $icon = '';
                            $color = '';
                            $title = '';
                            
                            switch($activity['type']) {
                                case 'favorite':
                                    $icon = 'fa-utensils';
                                    $color = 'var(--primary)';
                                    $title = 'Added to favorites';
                                    break;
                                case 'reservation':
                                    $icon = 'fa-calendar-check';
                                    $color = 'var(--success)';
                                    $title = 'Reservation created';
                                    break;
                                case 'offer':
                                    $icon = 'fa-tag';
                                    $color = 'var(--warning)';
                                    $title = 'New offer available';
                                    break;
                            }
                            ?>
                            <div style="display: flex; align-items: center; padding: 10px 0; border-bottom: 1px solid #eee;">
                                <div style="width: 40px; height: 40px; background: <?php echo $color; ?>; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                                    <i class="fas <?php echo $icon; ?>"></i>
                                </div>
                                <div>
                                    <p style="font-weight: 500;"><?php echo $title; ?></p>
                                    <p style="font-size: 12px; color: #999;">
                                        <?php echo htmlspecialchars($activity['name']); ?> - 
                                        <?php echo time_elapsed_string($activity['created_at']); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div style="background: linear-gradient(45deg, var(--primary), var(--secondary)); padding: 20px; border-radius: 10px; color: white;">
                        <h3 style="margin-bottom: 15px;">Special Offer</h3>
                        <?php if ($currentOffer): ?>
                            <p style="margin-bottom: 20px; font-size: 14px;"><?php echo htmlspecialchars($currentOffer['description']); ?></p>
                            <div style="background: rgba(255, 255, 255, 0.2); padding: 15px; border-radius: 10px; text-align: center;">
                                <p style="font-size: 12px; margin-bottom: 5px;">USE CODE AT CHECKOUT</p>
                                <p style="font-size: 24px; font-weight: 600;"><?php echo htmlspecialchars($currentOffer['code']); ?></p>
                                <p style="font-size: 12px;"><?php echo $currentOffer['discount_percent']; ?>% off <?php echo htmlspecialchars($currentOffer['applicable_items']); ?></p>
                            </div>
                        <?php else: ?>
                            <p style="margin-bottom: 20px; font-size: 14px;">Check back soon for special offers!</p>
                            <div style="background: rgba(255, 255, 255, 0.2); padding: 15px; border-radius: 10px; text-align: center;">
                                <p style="font-size: 14px;">No current offers</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <h3 style="margin-bottom: 15px; color: var(--dark);">Recommended For You</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px;">
                    <?php foreach ($recommendedDishes as $dish): ?>
                        <div style="background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);">
                            <img src="<?php echo htmlspecialchars($dish['image_url'] ?? 'https://via.placeholder.com/300x200?text=' . urlencode($dish['name'])); ?>" 
                                 alt="<?php echo htmlspecialchars($dish['name']); ?>" 
                                 style="width: 100%; height: 120px; object-fit: cover;">
                            <div style="padding: 15px;">
                                <h4 style="margin-bottom: 5px;"><?php echo htmlspecialchars($dish['name']); ?></h4>
                                <p style="font-size: 12px; color: #777; margin-bottom: 10px;"><?php echo htmlspecialchars($dish['short_description']); ?></p>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span style="font-weight: 600; color: var(--primary);">$<?php echo number_format($dish['price'], 2); ?></span>
                                    <button style="background: var(--primary); color: white; border: none; border-radius: 5px; padding: 5px 10px; font-size: 12px; cursor: pointer;">Order</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Dynamic Content Container -->
        <div id="dynamicContent" class="content-area" style="display: none;">
            <div class="loading">
                <div class="spinner"></div>
            </div>
        </div>
    </div>

    <!-- AI Chatbot -->
    <div class="chatbot-container">
        <div class="chatbot-btn" id="chatbotBtn">
            <i class="fas fa-robot"></i>
        </div>
        <div class="chatbot-window" id="chatbotWindow">
            <div class="chatbot-header">
                <h3>FOODIE - AI Assistant</h3>
                <div class="chatbot-close" id="chatbotClose">
                    <i class="fas fa-times"></i>
                </div>
            </div>
            <div class="chatbot-messages" id="chatbotMessages">
                <div class="message bot-message">
                    Hello <?php echo htmlspecialchars($user['name']); ?>! I'm your FOODIE-AI assistant. How can I help you today?
                </div>
            </div>
            <div class="chatbot-input">
                <input type="text" id="chatbotInput" placeholder="Type your message...">
                <button id="chatbotSend"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Toggle sidebar on mobile
            $('#menuToggle').click(function() {
                $('#sidebar').toggleClass('active');
            });

            // Menu item click handler
            // Menu item click handler
            $('.menu-item').click(function() {
                $('.menu-item').removeClass('active');
                $(this).addClass('active');
                
                const page = $(this).data('page');
                $('#pageTitle').text($(this).find('span').text());
                
                if(page === 'dashboard') {
                    $('#dashboardContent').show();
                    $('#dynamicContent').hide();
                } else if(page === 'logout') {
                    window.location.href = 'logout.php';
                } else if(page === 'restaurants') {
                    // Redirect to restaurants.php
                    window.location.href = 'restaurants.php';
                } else {
                    $('#dashboardContent').hide();
                    $('#dynamicContent').show().html(`
                        <div class="loading">
                            <div class="spinner"></div>
                        </div>
                    `);
                    
                    // Simulate loading content from server
                    setTimeout(() => {
                        $('#dynamicContent').load(`${page}.php`);
                    }, 800);
                }
            });

            // Card click handlers
            // Card click handlers
            $('#profileCard').click(function() {
                $('.menu-item[data-page="profile"]').click();
            });

            $('#menuCard').click(function() {
                $('.menu-item[data-page="menu"]').click();
            });

            $('#reservationCard').click(function() {
                $('.menu-item[data-page="reservation"]').click();
            });

            $('#offersCard').click(function() {
                $('.menu-item[data-page="offers"]').click();
            });

            // Add this if you have a restaurants card
            $('#restaurantsCard').click(function() {
                window.location.href = 'restaurants.php';
            });

            // Chatbot toggle
            $('#chatbotBtn, #chatBtn').click(function() {
                $('#chatbotWindow').toggleClass('active');
            });

            $('#chatbotClose').click(function() {
                $('#chatbotWindow').removeClass('active');
            });

            // Chatbot functionality
            $('#chatbotSend').click(sendMessage);
            $('#chatbotInput').keypress(function(e) {
                if(e.which === 13) {
                    sendMessage();
                }
            });

            function sendMessage() {
                const message = $('#chatbotInput').val().trim();
                if(message) {
                    $('#chatbotMessages').append(`
                        <div class="message user-message">
                            ${message}
                        </div>
                    `);
                    $('#chatbotInput').val('');
                    
                    // Scroll to bottom
                    const messages = $('#chatbotMessages');
                    messages.scrollTop(messages[0].scrollHeight);
                    
                    // Simulate bot response
                    setTimeout(() => {
                        $('#chatbotMessages').append(`
                            <div class="message bot-message">
                                Thanks for your message! How can I assist you with your restaurant experience?
                            </div>
                        `);
                        messages.scrollTop(messages[0].scrollHeight);
                    }, 1000);
                }
            }
        });
    </script>
</body>
</html>
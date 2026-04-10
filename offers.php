<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Fetch active offers from database
try {
    $currentDate = date('Y-m-d');
    $offers = $pdo->query("
        SELECT * FROM offers 
        WHERE end_date >= '$currentDate' 
        ORDER BY discount_percent DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $offerCount = count($offers);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discounts & Offers | Foodie AI</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #e67e22;
            --secondary: #2c3e50;
            --accent: #e74c3c;
            --light: #f9f9f9;
            --dark: #333;
            --success: #27ae60;
            --warning: #f39c12;
        }

        .offers-section {
            padding: 20px;
            background: #f5f5f5;
            min-height: 100vh;
        }

        .offers-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .offers-header h1 {
            font-size: 2rem;
            color: var(--secondary);
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }

        .offers-header h1::after {
            content: '';
            position: absolute;
            width: 50px;
            height: 3px;
            background: var(--primary);
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }

        .offers-header p {
            color: #666;
            font-size: 1rem;
        }

        .offers-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .offer-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .offer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }

        .offer-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--accent);
            color: white;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: bold;
            z-index: 2;
        }

        .offer-img {
            height: 150px;
            width: 100%;
            object-fit: cover;
            border-bottom: 3px solid var(--primary);
        }

        .offer-content {
            padding: 15px;
        }

        .offer-title {
            font-size: 1.1rem;
            color: var(--secondary);
            margin-bottom: 8px;
        }

        .offer-desc {
            color: #666;
            font-size: 0.85rem;
            margin-bottom: 12px;
        }

        .offer-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.8rem;
        }

        .offer-code {
            background: rgba(230, 126, 34, 0.1);
            color: var(--primary);
            padding: 4px 8px;
            border-radius: 3px;
            font-weight: 600;
        }

        .offer-valid {
            color: #666;
            font-style: italic;
        }

        .btn {
            display: inline-block;
            padding: 6px 12px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
            width: 100%;
        }

        .btn:hover {
            background: #d35400;
        }

        .no-offers {
            grid-column: 1 / -1;
            text-align: center;
            padding: 30px;
            color: #666;
            background: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        /* Modal styles */
        .coupon-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .coupon-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 400px;
            width: 90%;
            text-align: center;
            position: relative;
        }

        .close-modal {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 1.2rem;
            color: #666;
            cursor: pointer;
        }

        .coupon-icon {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .coupon-title {
            font-size: 1.2rem;
            color: var(--secondary);
            margin-bottom: 8px;
        }

        .coupon-text {
            color: #666;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }

        .coupon-code {
            background: rgba(230, 126, 34, 0.1);
            color: var(--primary);
            padding: 10px;
            border: 2px dashed var(--primary);
            border-radius: 6px;
            font-size: 1.2rem;
            font-weight: bold;
            margin: 15px 0;
            letter-spacing: 1px;
        }

        .coupon-valid {
            color: #666;
            font-size: 0.8rem;
            margin-bottom: 15px;
        }

        .coupon-btn {
            padding: 8px 15px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }

        @media (max-width: 768px) {
            .offers-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="offers-section">
        <div class="offers-header">
            <h1>Discounts & Offers</h1>
            <p>Exclusive deals and promotions just for you</p>
        </div>

        <div class="offers-container" id="offersContainer">
            <?php if (count($offers) > 0): ?>
                <?php foreach ($offers as $offer): ?>
                    <div class="offer-card">
                        <?php if (strtotime($offer['start_date']) > strtotime('-3 days')): ?>
                            <div class="offer-badge">New</div>
                        <?php endif; ?>
                        <img src="<?php echo htmlspecialchars($offer['image_url'] ?? 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80'); ?>" 
                             alt="<?php echo htmlspecialchars($offer['description']); ?>" 
                             class="offer-img">
                        <div class="offer-content">
                            <h3 class="offer-title"><?php echo htmlspecialchars($offer['title'] ?? $offer['description']); ?></h3>
                            <p class="offer-desc"><?php echo htmlspecialchars($offer['description']); ?></p>
                            <div class="offer-footer">
                                <span class="offer-code"><?php echo htmlspecialchars($offer['code']); ?></span>
                                <span class="offer-valid">Valid until: <?php echo date('M d, Y', strtotime($offer['end_date'])); ?></span>
                            </div>
                            <button class="btn view-offer-btn" 
                                    data-title="<?php echo htmlspecialchars($offer['title'] ?? $offer['description']); ?>"
                                    data-desc="<?php echo htmlspecialchars($offer['description']); ?>"
                                    data-code="<?php echo htmlspecialchars($offer['code']); ?>"
                                    data-valid="<?php echo date('M d, Y', strtotime($offer['end_date'])); ?>">
                                View Offer
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-offers">
                    <i class="fas fa-tag"></i>
                    <h3>No current offers</h3>
                    <p>Check back later for exciting deals!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Coupon Modal -->
    <div class="coupon-modal" id="couponModal">
        <div class="coupon-content">
            <span class="close-modal" id="closeCouponModal">&times;</span>
            <div class="coupon-icon">
                <i class="fas fa-tag"></i>
            </div>
            <h2 class="coupon-title" id="modalOfferTitle">Special Discount</h2>
            <p class="coupon-text" id="modalOfferDesc">Use this code to get an exclusive discount</p>
            <div class="coupon-code" id="modalOfferCode">FOODIE20</div>
            <p class="coupon-valid" id="modalOfferValid">Valid until: Dec 31, 2023</p>
            <button class="coupon-btn" id="copyCouponBtn">
                <i class="fas fa-copy"></i> Copy Code
            </button>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const couponModal = document.getElementById('couponModal');
            const closeCouponModal = document.getElementById('closeCouponModal');
            const copyCouponBtn = document.getElementById('copyCouponBtn');
            const modalOfferTitle = document.getElementById('modalOfferTitle');
            const modalOfferDesc = document.getElementById('modalOfferDesc');
            const modalOfferCode = document.getElementById('modalOfferCode');
            const modalOfferValid = document.getElementById('modalOfferValid');

            // View offer buttons
            document.querySelectorAll('.view-offer-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    modalOfferTitle.textContent = this.getAttribute('data-title');
                    modalOfferDesc.textContent = this.getAttribute('data-desc');
                    modalOfferCode.textContent = this.getAttribute('data-code');
                    modalOfferValid.textContent = 'Valid until: ' + this.getAttribute('data-valid');
                    couponModal.style.display = 'flex';
                });
            });

            // Close modal
            closeCouponModal.addEventListener('click', function() {
                couponModal.style.display = 'none';
            });

            // Close when clicking outside
            couponModal.addEventListener('click', function(e) {
                if (e.target === couponModal) {
                    couponModal.style.display = 'none';
                }
            });

            // Copy coupon code
            copyCouponBtn.addEventListener('click', function() {
                const code = modalOfferCode.textContent;
                navigator.clipboard.writeText(code).then(() => {
                    this.innerHTML = '<i class="fas fa-check"></i> Copied!';
                    setTimeout(() => {
                        this.innerHTML = '<i class="fas fa-copy"></i> Copy Code';
                    }, 2000);
                });
            });
        });
    </script>
</body>
</html>
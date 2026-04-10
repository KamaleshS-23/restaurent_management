<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found");
}

// Get user stats
$reservationCount = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE user_id = ?");
$reservationCount->execute([$userId]);
$reservationCount = $reservationCount->fetchColumn();

$favoriteCount = $pdo->prepare("SELECT COUNT(*) FROM user_favorites WHERE user_id = ?");
$favoriteCount->execute([$userId]);
$favoriteCount = $favoriteCount->fetchColumn();

$reviewCount = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ?");
$reviewCount->execute([$userId]);
$reviewCount = $reviewCount->fetchColumn();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate and sanitize input
    $name = filter_input(INPUT_POST, 'fullName', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    $birthday = filter_input(INPUT_POST, 'birthday', FILTER_SANITIZE_STRING);
    $address = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_STRING);
    $city = filter_input(INPUT_POST, 'city', FILTER_SANITIZE_STRING);
    $zip = filter_input(INPUT_POST, 'zip', FILTER_SANITIZE_STRING);
    $dietary = filter_input(INPUT_POST, 'dietary', FILTER_SANITIZE_STRING);
    $allergies = filter_input(INPUT_POST, 'allergies', FILTER_SANITIZE_STRING);
    $favoriteCuisines = json_decode($_POST['favorite_cuisines'] ?? '[]', true);
    
    // Basic validation
    if (empty($name)) {
        $errors[] = "Full name is required";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email is already taken by another user
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $userId]);
    if ($stmt->fetch()) {
        $errors[] = "Email is already registered";
    }
    
    // Handle password change if provided
    $currentPassword = $_POST['currentPassword'] ?? '';
    $newPassword = $_POST['newPassword'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    
    if (!empty($newPassword)) {
        if (empty($currentPassword)) {
            $errors[] = "Current password is required to change password";
        } elseif (!password_verify($currentPassword, $user['password'])) {
            $errors[] = "Current password is incorrect";
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = "New passwords do not match";
        } elseif (strlen($newPassword) < 8) {
            $errors[] = "Password must be at least 8 characters";
        }
    }
    
    // Handle file upload
    $avatarPath = $user['avatar'];
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/avatars/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileExt = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
        $fileName = 'user_' . $userId . '_' . time() . '.' . $fileExt;
        $targetPath = $uploadDir . $fileName;
        
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($_FILES['avatar']['type'], $allowedTypes)) {
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                $avatarPath = $targetPath;
                // Delete old avatar if it exists and isn't the default
                if (!empty($user['avatar']) && strpos($user['avatar'], 'ui-avatars.com') === false) {
                    @unlink($user['avatar']);
                }
            }
        }
    }
    
    // Update database if no errors
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $updateData = [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'birthday' => $birthday,
                'address' => $address,
                'city' => $city,
                'zip' => $zip,
                'dietary_preferences' => $dietary,
                'allergies' => $allergies,
                'favorite_cuisines' => json_encode($favoriteCuisines),
                'avatar' => $avatarPath,
                'id' => $userId
            ];
            
            // Add password to update if changed
            if (!empty($newPassword)) {
                $updateData['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
            
            $updateFields = [];
            foreach ($updateData as $key => $value) {
                if ($key !== 'id') {
                    $updateFields[] = "$key = :$key";
                }
            }
            
            $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($updateData);
            
            $pdo->commit();
            
            $_SESSION['success_message'] = "Profile updated successfully!";
            header("Location: profile.php");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($user['name']) ?>'s Profile</title>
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
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    body {
      background-color: #f5f5f7;
      color: var(--dark);
      line-height: 1.6;
    }
    
    .profile-container {
      max-width: 1200px;
      margin: 2rem auto;
      padding: 0 1rem;
    }
    
    .profile-header {
      display: flex;
      flex-wrap: wrap;
      gap: 2rem;
      background: white;
      border-radius: 10px;
      padding: 2rem;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
      margin-bottom: 2rem;
    }
    
    .avatar-container {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 1rem;
    }
    
    .avatar-wrapper {
      position: relative;
      width: 150px;
      height: 150px;
      border-radius: 50%;
      overflow: hidden;
      border: 5px solid white;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .profile-avatar {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .avatar-overlay {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0, 0, 0, 0.5);
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 0;
      transition: opacity 0.3s;
    }
    
    .avatar-wrapper:hover .avatar-overlay {
      opacity: 1;
    }
    
    .change-avatar-btn {
      color: white;
      font-size: 1.5rem;
      cursor: pointer;
    }
    
    .profile-stats {
      display: flex;
      gap: 1.5rem;
      text-align: center;
    }
    
    .stat-item {
      cursor: pointer;
      transition: transform 0.3s;
    }
    
    .stat-item:hover {
      transform: translateY(-5px);
    }
    
    .stat-value {
      display: block;
      font-size: 1.5rem;
      font-weight: bold;
      color: var(--primary);
    }
    
    .stat-label {
      font-size: 0.9rem;
      color: #777;
    }
    
    .profile-info {
      flex: 1;
      min-width: 300px;
    }
    
    .profile-name {
      font-size: 2rem;
      margin-bottom: 0.5rem;
      color: var(--dark);
    }
    
    .profile-email, .profile-member-since {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      margin-bottom: 0.5rem;
      color: #666;
    }
    
    .badges {
      display: flex;
      gap: 0.5rem;
      margin-top: 1rem;
    }
    
    .badge {
      padding: 0.3rem 0.8rem;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: bold;
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
    }
    
    .badge.premium {
      background: linear-gradient(45deg, #f6d365, #fda085);
      color: white;
    }
    
    .badge.verified {
      background: linear-gradient(45deg, #4facfe, #00f2fe);
      color: white;
    }
    
    .profile-form {
      background: white;
      border-radius: 10px;
      padding: 2rem;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }
    
    .form-section {
      margin-bottom: 2rem;
      padding-bottom: 1.5rem;
      border-bottom: 1px solid #eee;
    }
    
    .form-section:last-child {
      border-bottom: none;
      margin-bottom: 0;
      padding-bottom: 0;
    }
    
    .section-title {
      font-size: 1.2rem;
      margin-bottom: 1.5rem;
      color: var(--dark);
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .form-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 1.5rem;
      margin-bottom: 1.5rem;
    }
    
    .form-group {
      margin-bottom: 1rem;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 500;
      color: #555;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .input-with-icon {
      position: relative;
    }
    
    .input-with-icon i {
      position: absolute;
      left: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #999;
    }
    
    .input-with-icon input,
    .input-with-icon textarea,
    .input-with-icon select {
      width: 100%;
      padding: 12px 15px 12px 45px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 1rem;
      transition: border-color 0.3s;
    }
    
    .input-with-icon textarea {
      min-height: 100px;
      resize: vertical;
    }
    
    .input-with-icon input:focus,
    .input-with-icon textarea:focus,
    .input-with-icon select:focus {
      outline: none;
      border-color: var(--primary);
    }
    
    select {
      appearance: none;
      background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
      background-repeat: no-repeat;
      background-position: right 10px center;
      background-size: 1em;
    }
    
    .tags-container {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
      margin-top: 0.5rem;
    }
    
    .tag {
      padding: 0.5rem 1rem;
      background: #f0f0f0;
      border-radius: 20px;
      font-size: 0.9rem;
      cursor: pointer;
      transition: all 0.3s;
    }
    
    .tag.active {
      background: var(--primary);
      color: white;
    }
    
    .form-actions {
      display: flex;
      justify-content: flex-end;
      gap: 1rem;
      margin-top: 2rem;
    }
    
    .cancel-btn, .save-btn {
      padding: 0.8rem 1.5rem;
      border: none;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.3s;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .cancel-btn {
      background: #f0f0f0;
      color: #666;
    }
    
    .cancel-btn:hover {
      background: #e0e0e0;
    }
    
    .save-btn {
      background: var(--primary);
      color: white;
    }
    
    .save-btn:hover {
      background: #ff5252;
      transform: translateY(-2px);
      box-shadow: 0 5px 10px rgba(255, 107, 107, 0.3);
    }
    
    .notification {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 1rem 1.5rem;
      border-radius: 8px;
      color: white;
      font-weight: 500;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      transform: translateX(200%);
      transition: transform 0.3s;
      z-index: 1000;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .notification.show {
      transform: translateX(0);
    }
    
    .notification.success {
      background: var(--success);
    }
    
    .notification.error {
      background: #ff4757;
    }
    
    .notification.info {
      background: var(--info);
    }
    
    .error-message {
      color: #ff4757;
      font-size: 0.9rem;
      margin-top: 0.3rem;
      display: block;
    }
    
    @media (max-width: 768px) {
      .profile-header {
        flex-direction: column;
        align-items: center;
        text-align: center;
      }
      
      .profile-info {
        min-width: auto;
      }
      
      .badges {
        justify-content: center;
      }
      
      .form-actions {
        justify-content: center;
      }
    }
  </style>
</head>
<body>
<div class="profile-container">
  <?php if (isset($_SESSION['success_message'])): ?>
    <div class="notification show success" id="autoHideNotification">
      <i class="fas fa-check-circle"></i>
      <?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
    </div>
  <?php endif; ?>
  
  <?php if (!empty($errors)): ?>
    <div class="notification show error">
      <i class="fas fa-exclamation-circle"></i>
      <?= implode('<br>', $errors); ?>
    </div>
  <?php endif; ?>
  
  <div class="profile-header">
    <div class="avatar-container">
      <div class="avatar-wrapper">
        <img src="<?= htmlspecialchars($user['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($user['name']).'&background=random') ?>" 
             alt="User Avatar" class="profile-avatar" id="userAvatar">
        <div class="avatar-overlay">
          <label for="avatarUpload" class="change-avatar-btn">
            <i class="fas fa-camera"></i>
          </label>
        </div>
      </div>
      <div class="profile-stats">
        <div class="stat-item" onclick="window.location.href='reservations.php'">
          <span class="stat-value"><?= $reservationCount ?></span>
          <span class="stat-label">Reservations</span>
        </div>
        <div class="stat-item" onclick="window.location.href='favorites.php'">
          <span class="stat-value"><?= $favoriteCount ?></span>
          <span class="stat-label">Favorites</span>
        </div>
        <div class="stat-item" onclick="window.location.href='reviews.php'">
          <span class="stat-value"><?= $reviewCount ?></span>
          <span class="stat-label">Reviews</span>
        </div>
      </div>
    </div>
    
    <div class="profile-info">
      <h2 class="profile-name"><?= htmlspecialchars($user['name']) ?></h2>
      <p class="profile-email">
        <i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email']) ?>
      </p>
      <p class="profile-member-since">
        <i class="fas fa-calendar-alt"></i> Member since <?= date('F Y', strtotime($user['created_at'])) ?>
      </p>
      <div class="badges">
        <span class="badge premium"><i class="fas fa-crown"></i> Premium Member</span>
        <?php if ($user['is_verified']): ?>
          <span class="badge verified"><i class="fas fa-check-circle"></i> Verified</span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <form class="profile-form" method="post" action="profile.php" enctype="multipart/form-data" id="profileForm">
    <input type="file" id="avatarUpload" name="avatar" accept="image/*" style="display: none;">
    
    <div class="form-section">
      <h3 class="section-title"><i class="fas fa-user-edit"></i> Personal Information</h3>
      <div class="form-grid">
        <div class="form-group">
          <label for="fullName"><i class="fas fa-signature"></i> Full Name</label>
          <div class="input-with-icon">
            <input type="text" id="fullName" name="fullName" value="<?= htmlspecialchars($user['name']) ?>" required>
            <i class="fas fa-user"></i>
          </div>
        </div>

        <div class="form-group">
          <label for="email"><i class="fas fa-at"></i> Email</label>
          <div class="input-with-icon">
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
            <i class="fas fa-envelope"></i>
          </div>
        </div>

        <div class="form-group">
          <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
          <div class="input-with-icon">
            <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
            <i class="fas fa-mobile-alt"></i>
          </div>
        </div>

        <div class="form-group">
          <label for="birthday"><i class="fas fa-birthday-cake"></i> Birthday</label>
          <div class="input-with-icon">
            <input type="date" id="birthday" name="birthday" value="<?= htmlspecialchars($user['birthday'] ?? '') ?>">
            <i class="fas fa-calendar-day"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="form-section">
      <h3 class="section-title"><i class="fas fa-map-marker-alt"></i> Location Information</h3>
      <div class="form-group">
        <label for="address"><i class="fas fa-home"></i> Address</label>
        <div class="input-with-icon">
          <textarea id="address" name="address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
          <i class="fas fa-map-pin"></i>
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label for="city"><i class="fas fa-city"></i> City</label>
          <input type="text" id="city" name="city" value="<?= htmlspecialchars($user['city'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="zip"><i class="fas fa-mail-bulk"></i> ZIP Code</label>
          <input type="text" id="zip" name="zip" value="<?= htmlspecialchars($user['zip'] ?? '') ?>">
        </div>
      </div>
    </div>

    <div class="form-section">
      <h3 class="section-title"><i class="fas fa-utensils"></i> Food Preferences</h3>
      <div class="form-grid">
        <div class="form-group">
          <label for="dietary"><i class="fas fa-leaf"></i> Dietary Preferences</label>
          <select id="dietary" name="dietary">
            <?php
              $preferences = ['none', 'vegetarian', 'vegan', 'gluten-free', 'halal', 'kosher', 'keto', 'paleo'];
              $userPreference = $user['dietary_preferences'] ?? 'none';
              foreach ($preferences as $pref) {
                  $selected = $userPreference === $pref ? 'selected' : '';
                  echo "<option value=\"$pref\" $selected>" . ucfirst(str_replace('-', ' ', $pref)) . "</option>";
              }
            ?>
          </select>
        </div>
        <div class="form-group">
          <label for="allergies"><i class="fas fa-allergies"></i> Allergies</label>
          <input type="text" id="allergies" name="allergies" 
                 value="<?= htmlspecialchars($user['allergies'] ?? '') ?>" 
                 placeholder="e.g. Peanuts, Shellfish">
        </div>
      </div>
      <div class="form-group">
        <label><i class="fas fa-heart"></i> Favorite Cuisines</label>
        <div class="tags-container">
          <?php
            $cuisines = ['Italian', 'Mexican', 'Japanese', 'Indian', 'Thai', 'Chinese', 'Mediterranean', 'American'];
            $userCuisines = isset($user['favorite_cuisines']) ? json_decode($user['favorite_cuisines'], true) : [];
            foreach ($cuisines as $cuisine) {
              $active = in_array($cuisine, $userCuisines) ? 'active' : '';
              echo "<span class='tag $active' data-value='$cuisine'>$cuisine</span>";
            }
          ?>
          <input type="hidden" name="favorite_cuisines" id="favoriteCuisines" 
                 value="<?= htmlspecialchars($user['favorite_cuisines'] ?? '[]') ?>">
        </div>
      </div>
    </div>

    <div class="form-section">
      <h3 class="section-title"><i class="fas fa-lock"></i> Security</h3>
      <div class="form-group">
        <label for="currentPassword"><i class="fas fa-key"></i> Current Password</label>
        <div class="input-with-icon">
          <input type="password" id="currentPassword" name="currentPassword">
          <i class="fas fa-lock"></i>
        </div>
        <small class="error-message" id="currentPasswordError"></small>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label for="newPassword">New Password</label>
          <div class="input-with-icon">
            <input type="password" id="newPassword" name="newPassword">
            <i class="fas fa-lock"></i>
          </div>
          <small class="error-message" id="newPasswordError"></small>
        </div>
        <div class="form-group">
          <label for="confirmPassword">Confirm Password</label>
          <div class="input-with-icon">
            <input type="password" id="confirmPassword" name="confirmPassword">
            <i class="fas fa-lock"></i>
          </div>
          <small class="error-message" id="confirmPasswordError"></small>
        </div>
      </div>
    </div>

    <div class="form-actions">
      <button type="button" class="cancel-btn" id="cancelChanges">
        <i class="fas fa-times"></i> Cancel
      </button>
      <button type="submit" class="save-btn" id="saveChanges">
        <i class="fas fa-save"></i> Save Changes
      </button>
    </div>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide success notification after 5 seconds
    const autoHideNotification = document.getElementById('autoHideNotification');
    if (autoHideNotification) {
      setTimeout(() => {
        autoHideNotification.classList.remove('show');
      }, 5000);
    }
    
    // Avatar upload preview
    const avatarUpload = document.getElementById('avatarUpload');
    const userAvatar = document.getElementById('userAvatar');
    
    avatarUpload.addEventListener('change', function(e) {
      if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(event) {
          userAvatar.src = event.target.result;
        }
        reader.readAsDataURL(e.target.files[0]);
      }
    });
    
    // Tag selection for favorite cuisines
    const tags = document.querySelectorAll('.tag');
    const favoriteCuisinesInput = document.getElementById('favoriteCuisines');
    
    tags.forEach(tag => {
      tag.addEventListener('click', function() {
        this.classList.toggle('active');
        updateSelectedCuisines();
      });
    });
    
    function updateSelectedCuisines() {
      const selectedTags = Array.from(document.querySelectorAll('.tag.active'))
                               .map(tag => tag.dataset.value);
      favoriteCuisinesInput.value = JSON.stringify(selectedTags);
    }
    
    // Form validation
    const profileForm = document.getElementById('profileForm');
    const currentPassword = document.getElementById('currentPassword');
    const newPassword = document.getElementById('newPassword');
    const confirmPassword = document.getElementById('confirmPassword');
    
    profileForm.addEventListener('submit', function(e) {
      let isValid = true;
      
      // Clear previous errors
      document.querySelectorAll('.error-message').forEach(el => el.textContent = '');
      
      // Validate passwords if any password field is filled
      if (newPassword.value || confirmPassword.value) {
        if (!currentPassword.value) {
          document.getElementById('currentPasswordError').textContent = 'Current password is required';
          isValid = false;
        }
        
        if (newPassword.value.length > 0 && newPassword.value.length < 8) {
          document.getElementById('newPasswordError').textContent = 'Password must be at least 8 characters';
          isValid = false;
        }
        
        if (newPassword.value !== confirmPassword.value) {
          document.getElementById('confirmPasswordError').textContent = 'Passwords do not match';
          isValid = false;
        }
      }
      
      if (!isValid) {
        e.preventDefault();
      }
    });
    
    // Cancel button confirmation
    document.getElementById('cancelChanges').addEventListener('click', function() {
      Swal.fire({
        title: 'Discard changes?',
        text: "You have unsaved changes that will be lost.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, discard them!'
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.reload();
        }
      });
    });
  });
</script>
</body>
</html>
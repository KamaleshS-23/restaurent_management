<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Validate and sanitize recipe ID
$recipe_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$recipe_id) {
    $_SESSION['error'] = "Invalid recipe ID";
    header("Location: recipes.php");
    exit;
}

try {
    // Get recipe information with author details
    $stmt = $pdo->prepare("
        SELECT r.*, u.name AS author_name, u.avatar AS author_avatar 
        FROM recipes r
        JOIN users u ON r.user_id = u.id
        WHERE r.id = ? AND r.status = 'published'
    ");
    $stmt->execute([$recipe_id]);
    $recipe = $stmt->fetch();
    
    if (!$recipe) {
        $_SESSION['error'] = "Recipe not found or not published";
        header("Location: recipes.php");
        exit;
    }
    
    // Check if recipe is favorited by current user
    $is_favorite = false;
    $fav_stmt = $pdo->prepare("SELECT COUNT(*) FROM user_favorites WHERE user_id = ? AND recipe_id = ?");
    $fav_stmt->execute([$_SESSION['user_id'], $recipe_id]);
    if ($fav_stmt->fetchColumn() > 0) {
        $is_favorite = true;
    }
    
    // Convert ingredients and instructions from text to arrays
    $ingredients = array_filter(explode("\n", $recipe['ingredients']));
    $instructions = array_filter(explode("\n", $recipe['instructions']));
    
    // Get similar recipes (same category, excluding current recipe)
    $similar_stmt = $pdo->prepare("
        SELECT id, title, image_path, prep_time, cook_time, difficulty 
        FROM recipes 
        WHERE category = ? AND id != ? AND status = 'published'
        ORDER BY RAND() LIMIT 3
    ");
    $similar_stmt->execute([$recipe['category'], $recipe_id]);
    $similar_recipes = $similar_stmt->fetchAll();
    
    // Increment view count
    $view_stmt = $pdo->prepare("UPDATE recipes SET views = views + 1 WHERE id = ?");
    $view_stmt->execute([$recipe_id]);
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header("Location: recipes.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GourmetHub - <?php echo htmlspecialchars($recipe['title']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/main.css">
    <style>
        /* Your existing CSS styles from the original code */
        /* ... */
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <main class="main-content">
        <div class="recipe-container">
            <div class="recipe-header">
                <h1 class="recipe-title"><?php echo htmlspecialchars($recipe['title']); ?></h1>
                
                <div class="author-info">
                    <img src="<?php echo htmlspecialchars($recipe['author_avatar'] ?? 'assets/default-avatar.png'); ?>" 
                         alt="<?php echo htmlspecialchars($recipe['author_name']); ?>" 
                         class="author-avatar">
                    <span class="author-name"><?php echo htmlspecialchars($recipe['author_name']); ?></span>
                </div>
                
                <div class="recipe-meta">
                    <span class="recipe-meta-item">
                        <i class="fas fa-utensils"></i> <?php echo htmlspecialchars($recipe['category']); ?>
                    </span>
                    <span class="recipe-meta-item">
                        <i class="fas fa-globe-americas"></i> <?php echo htmlspecialchars($recipe['cuisine']); ?>
                    </span>
                    <span class="recipe-meta-item">
                        <i class="fas fa-clock"></i> 
                        <?php echo ($recipe['prep_time'] + $recipe['cook_time']); ?> mins total
                        (<?php echo $recipe['prep_time']; ?> prep, <?php echo $recipe['cook_time']; ?> cook)
                    </span>
                    <span class="recipe-meta-item">
                        <i class="fas fa-user-friends"></i> <?php echo htmlspecialchars($recipe['servings']); ?> servings
                    </span>
                    <span class="recipe-meta-item">
                        <i class="fas fa-tachometer-alt"></i> <?php echo htmlspecialchars($recipe['difficulty']); ?>
                    </span>
                    <span class="recipe-meta-item">
                        <i class="fas fa-eye"></i> <?php echo $recipe['views']; ?> views
                    </span>
                </div>
                
                <?php if (!empty($recipe['image_path'])): ?>
                    <img src="<?php echo htmlspecialchars($recipe['image_path']); ?>" 
                         alt="<?php echo htmlspecialchars($recipe['title']); ?>" 
                         class="recipe-image">
                <?php endif; ?>
            </div>
            
            <?php if (!empty($recipe['description'])): ?>
                <div class="recipe-description">
                    <?php echo nl2br(htmlspecialchars($recipe['description'])); ?>
                </div>
            <?php endif; ?>
            
            <div class="recipe-content">
                <div class="recipe-section">
                    <h2 class="section-title">Ingredients</h2>
                    <ul class="ingredients-list">
                        <?php foreach ($ingredients as $ingredient): ?>
                            <li><?php echo htmlspecialchars(trim($ingredient)); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <div class="recipe-section">
                    <h2 class="section-title">Instructions</h2>
                    <ol class="instructions-list">
                        <?php foreach ($instructions as $instruction): ?>
                            <li><?php echo nl2br(htmlspecialchars(trim($instruction))); ?></li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </div>
            
            <div class="recipe-actions">
                <form action="favorite_handler.php" method="POST" style="display: inline;">
                    <input type="hidden" name="recipe_id" value="<?php echo $recipe_id; ?>">
                    <button type="submit" class="btn btn-favorite">
                        <i class="fas fa-heart"></i>
                        <?php echo $is_favorite ? 'Remove Favorite' : 'Add to Favorites'; ?>
                    </button>
                </form>
                
                <a href="recipes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Recipes
                </a>
                
                <?php if ($_SESSION['user_id'] == $recipe['user_id'] || $_SESSION['role'] === 'admin'): ?>
                    <a href="edit_recipe.php?id=<?php echo $recipe_id; ?>" class="btn btn-secondary">
                        <i class="fas fa-edit"></i> Edit Recipe
                    </a>
                    <a href="delete_recipe.php?id=<?php echo $recipe_id; ?>" class="btn btn-secondary" 
                       onclick="return confirm('Are you sure you want to delete this recipe?');">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                <?php endif; ?>
                
                <!-- Print button -->
                <button onclick="window.print()" class="btn btn-secondary">
                    <i class="fas fa-print"></i> Print Recipe
                </button>
            </div>
            
            <?php if (!empty($similar_recipes)): ?>
                <div class="similar-recipes">
                    <h2 class="similar-title">More <?php echo htmlspecialchars($recipe['category']); ?> Recipes</h2>
                    <div class="similar-grid">
                        <?php foreach ($similar_recipes as $similar): ?>
                            <div class="similar-card">
                                <?php if (!empty($similar['image_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($similar['image_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($similar['title']); ?>">
                                <?php endif; ?>
                                <div class="similar-card-body">
                                    <h3 class="similar-card-title"><?php echo htmlspecialchars($similar['title']); ?></h3>
                                    <div class="similar-card-meta">
                                        <span><i class="fas fa-clock"></i> <?php echo ($similar['prep_time'] + $similar['cook_time']); ?> mins</span>
                                        <span><i class="fas fa-tachometer-alt"></i> <?php echo htmlspecialchars($similar['difficulty']); ?></span>
                                    </div>
                                    <a href="food_recipe.php?id=<?php echo $similar['id']; ?>" class="similar-card-link">
                                        View Recipe <i class="fas fa-chevron-right"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="similar-recipes">
                    <h2 class="similar-title">More Recipes</h2>
                    <div class="empty-similar">
                        No similar recipes found. Why not <a href="add_recipe.php">add one</a>?
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include 'footer.php'; ?>
    
    <script src="js/main.js"></script>
    <script>
        // Add to meal planner functionality
        document.querySelectorAll('.add-to-meal-plan').forEach(button => {
            button.addEventListener('click', function() {
                const recipeId = this.dataset.recipeId;
                // AJAX call to add to meal plan
                fetch('add_to_meal_plan.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `recipe_id=${recipeId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Recipe added to your meal plan!');
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            });
        });
    </script>
</body>
</html>
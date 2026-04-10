<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get filter parameters
$category = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_STRING);
$cuisine = filter_input(INPUT_GET, 'cuisine', FILTER_SANITIZE_STRING);
$difficulty = filter_input(INPUT_GET, 'difficulty', FILTER_SANITIZE_STRING);
$search = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);

// Build query based on filters
$query = "SELECT r.*, u.name AS author_name FROM recipes r 
          JOIN users u ON r.user_id = u.id 
          WHERE r.status = 'published'";
$params = [];

if (!empty($category)) {
    $query .= " AND r.category = ?";
    $params[] = $category;
}

if (!empty($cuisine)) {
    $query .= " AND r.cuisine = ?";
    $params[] = $cuisine;
}

if (!empty($difficulty)) {
    $query .= " AND r.difficulty = ?";
    $params[] = $difficulty;
}

if (!empty($search)) {
    $query .= " AND (r.title LIKE ? OR r.description LIKE ? OR r.ingredients LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$query .= " ORDER BY r.created_at DESC";

try {
    // Get filtered recipes
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $recipes = $stmt->fetchAll();
    
    // Get distinct categories, cuisines, and difficulties for filters
    $categories = $pdo->query("SELECT DISTINCT category FROM recipes WHERE status = 'published' ORDER BY category")->fetchAll();
    $cuisines = $pdo->query("SELECT DISTINCT cuisine FROM recipes WHERE status = 'published' ORDER BY cuisine")->fetchAll();
    $difficulties = $pdo->query("SELECT DISTINCT difficulty FROM recipes WHERE status = 'published' ORDER BY difficulty")->fetchAll();
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    $recipes = [];
    $categories = [];
    $cuisines = [];
    $difficulties = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GourmetHub - Browse Recipes</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/main.css">
    <style>
        .recipes-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .filter-group {
            margin-bottom: 0;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        
        .filter-group select, 
        .filter-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .filter-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #ff6b6b, #ff9e9e);
            color: white;
        }
        
        .btn-secondary {
            background: #f1f1f1;
            color: #333;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0,0,0,0.1);
        }
        
        .recipes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }
        
        .recipe-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        
        .recipe-card:hover {
            transform: translateY(-5px);
        }
        
        .recipe-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }
        
        .recipe-card-body {
            padding: 20px;
        }
        
        .recipe-title {
            font-size: 18px;
            margin-bottom: 10px;
            color: #333;
            font-weight: 600;
        }
        
        .recipe-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
            font-size: 13px;
            color: #777;
        }
        
        .recipe-meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .recipe-meta-item i {
            color: #ff6b6b;
        }
        
        .recipe-description {
            color: #555;
            font-size: 14px;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .recipe-actions {
            display: flex;
            gap: 10px;
        }
        
        .no-recipes {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 10px;
            grid-column: 1 / -1;
        }
        
        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <main class="main-content">
        <div class="recipes-container">
            <h1>Browse Recipes</h1>
            
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                    <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['category']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="cuisine">Cuisine</label>
                        <select id="cuisine" name="cuisine">
                            <option value="">All Cuisines</option>
                            <?php foreach ($cuisines as $cus): ?>
                                <option value="<?php echo htmlspecialchars($cus['cuisine']); ?>" 
                                    <?php echo $cuisine === $cus['cuisine'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cus['cuisine']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="difficulty">Difficulty</label>
                        <select id="difficulty" name="difficulty">
                            <option value="">All Levels</option>
                            <?php foreach ($difficulties as $diff): ?>
                                <option value="<?php echo htmlspecialchars($diff['difficulty']); ?>" 
                                    <?php echo $difficulty === $diff['difficulty'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($diff['difficulty']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="search">Search</label>
                        <input type="text" id="search" name="search" placeholder="Search recipes..." 
                               value="<?php echo htmlspecialchars($search ?? ''); ?>">
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="recipes.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </form>
            </div>
            
            <?php if (empty($recipes)): ?>
                <div class="no-recipes">
                    <h3>No recipes found</h3>
                    <p>Try adjusting your filters or <a href="add_recipe.php">add a new recipe</a>.</p>
                </div>
            <?php else: ?>
                <div class="recipes-grid">
                    <?php foreach ($recipes as $recipe): ?>
                        <div class="recipe-card">
                            <?php if (!empty($recipe['image_path'])): ?>
                                <img src="<?php echo htmlspecialchars($recipe['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($recipe['title']); ?>" 
                                     class="recipe-image">
                            <?php else: ?>
                                <img src="assets/default-recipe.jpg" alt="Default recipe image" class="recipe-image">
                            <?php endif; ?>
                            
                            <div class="recipe-card-body">
                                <h3 class="recipe-title"><?php echo htmlspecialchars($recipe['title']); ?></h3>
                                
                                <div class="recipe-meta">
                                    <span class="recipe-meta-item">
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($recipe['author_name']); ?>
                                    </span>
                                    <span class="recipe-meta-item">
                                        <i class="fas fa-clock"></i> <?php echo ($recipe['prep_time'] + $recipe['cook_time']); ?> mins
                                    </span>
                                    <span class="recipe-meta-item">
                                        <i class="fas fa-tachometer-alt"></i> <?php echo htmlspecialchars($recipe['difficulty']); ?>
                                    </span>
                                </div>
                                
                                <p class="recipe-description">
                                    <?php echo htmlspecialchars(substr($recipe['description'], 0, 150)); ?>
                                    <?php if (strlen($recipe['description']) > 150) echo '...'; ?>
                                </p>
                                
                                <div class="recipe-actions">
                                    <a href="food_recipe.php?id=<?php echo $recipe['id']; ?>" class="btn btn-primary">
                                        View Recipe
                                    </a>
                                    
                                    <?php if ($_SESSION['user_id'] == $recipe['user_id'] || $_SESSION['role'] === 'admin'): ?>
                                        <a href="edit_recipe.php?id=<?php echo $recipe['id']; ?>" class="btn btn-secondary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include 'footer.php'; ?>
    
    <script src="js/main.js"></script>
</body>
</html>
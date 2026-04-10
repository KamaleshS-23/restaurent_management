<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        $required = ['title', 'description', 'category', 'cuisine', 'prep_time', 'cook_time', 'servings', 'difficulty'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields");
            }
        }

        $title = $_POST['title'];
        $description = $_POST['description'];
        $ingredients = implode("\n", $_POST['ingredients'] ?? []);
        $instructions = implode("\n", $_POST['instructions'] ?? []);
        $category = $_POST['category'];
        $cuisine = $_POST['cuisine'];
        $prep_time = $_POST['prep_time'];
        $cook_time = $_POST['cook_time'];
        $servings = $_POST['servings'];
        $difficulty = $_POST['difficulty'];
        
        // Handle file upload
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/recipes/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Validate image file
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_info = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($file_info, $_FILES['image']['tmp_name']);
            
            if (!in_array($mime_type, $allowed_types)) {
                throw new Exception("Only JPG, PNG, and GIF images are allowed");
            }
            
            $file_ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid('recipe_') . '.' . $file_ext;
            $target_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                $image_path = $target_path;
            } else {
                throw new Exception("Failed to upload image");
            }
        } else {
            throw new Exception("Please upload an image for your recipe");
        }
        
        // Insert into database
        $stmt = $pdo->prepare("
            INSERT INTO recipes 
            (user_id, title, description, ingredients, instructions, category, cuisine, prep_time, cook_time, servings, difficulty, image_path, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $_SESSION['user_id'],
            $title,
            $description,
            $ingredients,
            $instructions,
            $category,
            $cuisine,
            $prep_time,
            $cook_time,
            $servings,
            $difficulty,
            $image_path
        ]);
        
        $_SESSION['success_message'] = "Recipe added successfully!";
        header("Location: add_recipe.php");
        exit;
        
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GourmetHub - Add Recipe</title>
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

        /* Add Recipe Page Styling */
        .recipe-form-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            position: relative;
            overflow: hidden;
        }

        .recipe-form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 8px;
            background: linear-gradient(90deg, #ff6b6b, #ff9e9e, #ffd166, #06d6a0, #118ab2);
        }

        .recipe-form-header {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }

        .recipe-form-header h2 {
            font-size: 28px;
            color: var(--dark);
            margin-bottom: 10px;
            font-weight: 600;
            position: relative;
            display: inline-block;
        }

        .recipe-form-header h2::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 2px;
        }

        .recipe-form-header p {
            color: #777;
            font-size: 15px;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 500;
            color: var(--dark);
            font-size: 15px;
            position: relative;
            padding-left: 15px;
        }

        .form-group label::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 8px;
            height: 8px;
            background: var(--primary);
            border-radius: 50%;
        }

        .form-control {
            width: 100%;
            padding: 14px 18px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            background-color: #f9f9f9;
        }

        .form-control:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.15);
            background-color: white;
        }

        textarea.form-control {
            min-height: 140px;
            resize: vertical;
        }

        .form-row {
            display: flex;
            gap: 25px;
            margin-bottom: 25px;
        }

        .form-col {
            flex: 1;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.4s;
            display: block;
            width: 100%;
            margin-top: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(255, 107, 107, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
        }

        .btn-submit:active {
            transform: translateY(1px);
        }

        .btn-submit::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }

        .btn-submit:hover::after {
            left: 100%;
        }

        .image-upload-container {
            position: relative;
            margin-bottom: 25px;
        }

        .image-preview-container {
            position: relative;
            width: 100%;
            height: 250px;
            border-radius: 12px;
            overflow: hidden;
            border: 2px dashed #e0e0e0;
            background-color: #f9f9f9;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
            cursor: pointer;
        }

        .image-preview-container:hover {
            border-color: var(--primary);
            background-color: rgba(255, 107, 107, 0.03);
        }

        .image-preview-container.drag-over {
            border-color: var(--primary);
            background-color: rgba(255, 107, 107, 0.05);
        }

        .image-preview {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: none;
        }

        .upload-icon {
            font-size: 50px;
            color: var(--primary);
            margin-bottom: 15px;
            opacity: 0.7;
            transition: all 0.3s;
        }

        .image-preview-container:hover .upload-icon {
            opacity: 1;
            transform: translateY(-5px);
        }

        .upload-text {
            text-align: center;
            color: #777;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .upload-hint {
            font-size: 13px;
            color: #aaa;
        }

        .file-input {
            position: absolute;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            top: 0;
            left: 0;
        }

        .ingredient-section, .instruction-section {
            background-color: #f9f9f9;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid #eee;
        }

        .section-title {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            color: var(--dark);
        }

        .section-title i {
            margin-right: 10px;
            color: var(--primary);
        }

        .ingredient-list, .instruction-list {
            margin-top: 15px;
        }

        .ingredient-item, .instruction-item {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            align-items: center;
            position: relative;
            padding: 15px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }

        .ingredient-item:hover, .instruction-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transform: translateY(-2px);
        }

        .ingredient-item input, .instruction-item textarea {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            background-color: #f9f9f9;
        }

        .instruction-item textarea {
            min-height: 80px;
            resize: vertical;
        }

        .remove-btn {
            background: var(--primary);
            color: white;
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            flex-shrink: 0;
        }

        .remove-btn:hover {
            background: #ff4757;
            transform: rotate(90deg);
        }

        .add-btn {
            background: linear-gradient(135deg, #06d6a0, #1b9aaa);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 10px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
            box-shadow: 0 3px 10px rgba(6, 214, 160, 0.2);
        }

        .add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(6, 214, 160, 0.3);
        }

        .add-btn i {
            font-size: 12px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        .alert::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 5px;
            height: 100%;
        }

        .alert-success {
            background: rgba(46, 213, 115, 0.1);
            color: #1f7d2e;
            border: 1px solid rgba(46, 213, 115, 0.2);
        }

        .alert-success::before {
            background: #2ed573;
        }

        .alert-error {
            background: rgba(255, 107, 107, 0.1);
            color: #d63031;
            border: 1px solid rgba(255, 107, 107, 0.2);
        }

        .alert-error::before {
            background: var(--primary);
        }

        .alert i {
            margin-right: 12px;
            font-size: 18px;
        }

        /* Animation for new items */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .new-item {
            animation: fadeIn 0.4s ease-out;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 15px;
            }
            
            .recipe-form-container {
                padding: 20px;
            }
            
            .image-preview-container {
                height: 200px;
            }
        }

        /* Floating decoration elements */
        .floating-spice {
            position: absolute;
            opacity: 0.1;
            z-index: -1;
        }

        .floating-spice:nth-child(1) {
            top: 50px;
            right: 50px;
            font-size: 80px;
            color: var(--primary);
            transform: rotate(15deg);
        }

        .floating-spice:nth-child(2) {
            bottom: 30px;
            left: 40px;
            font-size: 60px;
            color: #ffd166;
            transform: rotate(-10deg);
        }

        .floating-spice:nth-child(3) {
            top: 150px;
            left: 30px;
            font-size: 50px;
            color: #06d6a0;
            transform: rotate(5deg);
        }
    </style>
</head>
<body>
    <!-- Your existing sidebar and header -->
    
    <div class="main-content">
        <div class="header">
            <div class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </div>
            <h1>Add New Recipe</h1>
            <div class="user-actions">
                <!-- Your existing notification and chat buttons -->
            </div>
        </div>
        
        <div class="content-area">
            <div class="recipe-form-container">
                <!-- Floating decorative elements -->
                <i class="fas fa-pepper-hot floating-spice"></i>
                <i class="fas fa-lemon floating-spice"></i>
                <i class="fas fa-seedling floating-spice"></i>
                
                <div class="recipe-form-header">
                    <h2>Share Your Culinary Masterpiece</h2>
                    <p>Fill out the form below to add your special recipe to our collection</p>
                </div>
                
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                
                <form action="add_recipe.php" method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="title">Recipe Title</label>
                                <input type="text" id="title" name="title" class="form-control" required placeholder="e.g., Creamy Garlic Pasta">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="category">Category</label>
                                <select id="category" name="category" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <option value="Breakfast">Breakfast</option>
                                    <option value="Lunch">Lunch</option>
                                    <option value="Dinner">Dinner</option>
                                    <option value="Dessert">Dessert</option>
                                    <option value="Appetizer">Appetizer</option>
                                    <option value="Snack">Snack</option>
                                    <option value="Beverage">Beverage</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="cuisine">Cuisine</label>
                                <select id="cuisine" name="cuisine" class="form-control" required>
                                    <option value="">Select Cuisine</option>
                                    <option value="Italian">Italian</option>
                                    <option value="Indian">Indian</option>
                                    <option value="Mexican">Mexican</option>
                                    <option value="Chinese">Chinese</option>
                                    <option value="Japanese">Japanese</option>
                                    <option value="American">American</option>
                                    <option value="Mediterranean">Mediterranean</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="difficulty">Difficulty Level</label>
                                <select id="difficulty" name="difficulty" class="form-control" required>
                                    <option value="Easy">Easy</option>
                                    <option value="Medium">Medium</option>
                                    <option value="Hard">Hard</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="prep_time">Prep Time (minutes)</label>
                                <input type="number" id="prep_time" name="prep_time" class="form-control" required min="1">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="cook_time">Cook Time (minutes)</label>
                                <input type="number" id="cook_time" name="cook_time" class="form-control" required min="1">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="servings">Servings</label>
                                <input type="number" id="servings" name="servings" class="form-control" required min="1">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" required placeholder="Tell us about your recipe..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Recipe Image</label>
                        <div class="image-upload-container">
                            <div class="image-preview-container" id="imagePreviewContainer">
                                <img id="imagePreview" class="image-preview" alt="Preview">
                                <i class="fas fa-cloud-upload-alt upload-icon"></i>
                                <p class="upload-text">Drag & drop your image here or click to browse</p>
                                <p class="upload-hint">Recommended size: 800x600px (JPEG, PNG)</p>
                                <input type="file" id="image" name="image" class="file-input" accept="image/*" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="ingredient-section">
                        <div class="section-title">
                            <i class="fas fa-carrot"></i>
                            <h3>Ingredients</h3>
                        </div>
                        <div class="ingredient-list" id="ingredientList">
                            <div class="ingredient-item">
                                <input type="text" name="ingredients[]" class="form-control" placeholder="e.g., 2 cups flour" required>
                                <button type="button" class="remove-btn" onclick="removeIngredient(this)"><i class="fas fa-times"></i></button>
                            </div>
                        </div>
                        <button type="button" class="add-btn" onclick="addIngredient()">
                            <i class="fas fa-plus"></i> Add Ingredient
                        </button>
                    </div>
                    
                    <div class="instruction-section">
                        <div class="section-title">
                            <i class="fas fa-list-ol"></i>
                            <h3>Instructions</h3>
                        </div>
                        <div class="instruction-list" id="instructionList">
                            <div class="instruction-item">
                                <textarea name="instructions[]" class="form-control" placeholder="Step 1..." required></textarea>
                                <button type="button" class="remove-btn" onclick="removeInstruction(this)"><i class="fas fa-times"></i></button>
                            </div>
                        </div>
                        <button type="button" class="add-btn" onclick="addInstruction()">
                            <i class="fas fa-plus"></i> Add Step
                        </button>
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-plus-circle"></i> Add Recipe
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Drag and drop for image upload
            const dropArea = document.getElementById('imagePreviewContainer');
            const fileInput = document.querySelector('.file-input');
            
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, preventDefaults, false);
            });
            
            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            ['dragenter', 'dragover'].forEach(eventName => {
                dropArea.addEventListener(eventName, highlight, false);
            });
            
            ['dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, unhighlight, false);
            });
            
            function highlight() {
                dropArea.classList.add('drag-over');
            }
            
            function unhighlight() {
                dropArea.classList.remove('drag-over');
            }
            
            dropArea.addEventListener('drop', handleDrop, false);
            
            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                fileInput.files = files;
                handleFiles(files);
            }
            
            fileInput.addEventListener('change', function() {
                handleFiles(this.files);
            });
            
            function handleFiles(files) {
                const file = files[0];
                if (file && file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = document.getElementById('imagePreview');
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                        document.querySelector('.upload-icon').style.display = 'none';
                        document.querySelector('.upload-text').style.display = 'none';
                        document.querySelector('.upload-hint').style.display = 'none';
                    };
                    reader.readAsDataURL(file);
                }
            }
        });
        
        // Dynamic ingredient/instruction fields
        function addIngredient() {
            const container = document.getElementById('ingredientList');
            const div = document.createElement('div');
            div.className = 'ingredient-item new-item';
            div.innerHTML = `
                <input type="text" name="ingredients[]" class="form-control" placeholder="e.g., 2 cups flour" required>
                <button type="button" class="remove-btn" onclick="removeIngredient(this)"><i class="fas fa-times"></i></button>
            `;
            container.appendChild(div);
            
            // Focus on the new input
            const inputs = div.getElementsByTagName('input');
            if (inputs.length > 0) {
                inputs[0].focus();
            }
        }
        
        function removeIngredient(button) {
            const items = document.querySelectorAll('#ingredientList .ingredient-item');
            if (items.length > 1) {
                button.closest('.ingredient-item').remove();
            } else {
                button.closest('.ingredient-item').querySelector('input').value = '';
            }
        }
        
        function addInstruction() {
            const container = document.getElementById('instructionList');
            const div = document.createElement('div');
            div.className = 'instruction-item new-item';
            div.innerHTML = `
                <textarea name="instructions[]" class="form-control" placeholder="Step ${container.children.length + 1}..." required></textarea>
                <button type="button" class="remove-btn" onclick="removeInstruction(this)"><i class="fas fa-times"></i></button>
            `;
            container.appendChild(div);
            
            // Focus on the new textarea
            const textareas = div.getElementsByTagName('textarea');
            if (textareas.length > 0) {
                textareas[0].focus();
            }
        }
        
        function removeInstruction(button) {
            const items = document.querySelectorAll('#instructionList .instruction-item');
            if (items.length > 1) {
                button.closest('.instruction-item').remove();
            } else {
                button.closest('.instruction-item').querySelector('textarea').value = '';
            }
        }
    </script>
</body>
</html>
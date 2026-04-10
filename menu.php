<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foodie AI - Modern Restaurant Menu</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #ff6b6b; /* Vibrant red */
            --secondary: #333;
            --accent: #feca57; /* Golden yellow */
            --light: #f4f4f4;
            --dark: #222;
            --success: #4cd137;
            --warning: #ffa502;
            --veg: #2ecc71;
            --nonveg: #e74c3c;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light);
            color: var(--dark);
            line-height: 1.7;
        }

        header {
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)),
                        url('https://images.unsplash.com/photo-1555122083-c56cd41591a1?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 5rem 2rem;
            margin-bottom: 3rem;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
        }

        h1 {
            font-size: 4rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.4);
        }

        .subtitle {
            font-size: 1.5rem;
            font-style: italic;
            opacity: 0.8;
            margin-bottom: 2rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .filter-bar {
            background-color: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            display: flex;
            gap: 20px;
            margin-bottom: 2.5rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        label {
            font-weight: 600;
            color: var(--secondary);
        }

        select, input[type="text"] {
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
            background-color: var(--light);
            transition: border-color 0.3s ease;
            min-width: 150px;
        }

        select:focus, input[type="text"]:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(255, 107, 107, 0.2);
        }

        #searchInput {
            flex-grow: 1;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="%23777" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>');
            background-repeat: no-repeat;
            background-position: 10px center;
            padding-left: 35px;
            min-width: 250px;
        }

        .menu-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(45%, 1fr)); /* Adjust minmax for spacing */
            gap: 20px; /* Adjust gap for spacing between items */
            margin-bottom: 3rem;
        }

        .menu-item {
            background-color: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
            position: relative;
        }

        .menu-item:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .item-image {
            height: 200px;
            width: 100%;
            object-fit: cover;
            border-bottom: 3px solid var(--primary);
        }

        .item-details {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }

        .item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .item-name {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--secondary);
        }

        .item-price {
            font-size: 1.2rem;
            color: var(--accent);
            font-weight: bold;
        }

        .item-category {
            background-color: var(--primary);
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 5px;
            font-size: 0.85rem;
            align-self: flex-start;
        }

        .item-description {
            color: #555;
            font-size: 0.95rem;
        }

        .diet-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            font-weight: 500;
            color: #777;
            margin-top: 0.5rem;
        }

        .veg-icon, .nonveg-icon {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: 2px solid white;
            box-shadow: 0 0 0 2px currentColor;
        }

        .veg-icon {
            color: var(--veg);
        }

        .nonveg-icon {
            color: var(--nonveg);
        }

        .special-offer {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: var(--accent);
            color: var(--dark);
            padding: 0.4rem 0.6rem;
            border-radius: 5px;
            font-size: 0.8rem;
            font-weight: bold;
            z-index: 10;
        }

        .no-items {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            color: #777;
            font-size: 1.1rem;
        }

        .no-items i {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--warning);
        }

        footer {
            background-color: var(--secondary);
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: 4rem;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
        }

        .social-links a {
            color: white;
            margin: 0 1rem;
            font-size: 1.3rem;
            transition: color 0.3s ease;
        }

        .social-links a:hover {
            color: var(--primary);
        }

        @media (max-width: 768px) {
            h1 {
                font-size: 3rem;
            }

            .subtitle {
                font-size: 1.2rem;
            }

            .filter-bar {
                flex-direction: column;
                gap: 1rem;
            }

            .filter-group {
                width: 100%;
            }

            select, input[type="text"] {
                width: 100%;
                min-width: auto;
            }

            .menu-list {
                grid-template-columns: 1fr;
            }
        }

        /* Animation */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .menu-item {
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
        }

        .menu-item:nth-child(odd) {
            animation-delay: 0.1s;
        }

        .menu-item:nth-child(even) {
            animation-delay: 0.2s;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

    <header>
        <div class="header-content">
            <h1>Explore Our Delicious Menu</h1>
            <p class="subtitle">Taste the innovation in every bite.</p>
        </div>
    </header>

    <div class="container">
        <div class="filter-bar">
            <div class="filter-group">
                <label for="categoryFilter"><i class="fas fa-filter"></i> Category:</label>
                <select id="categoryFilter">
                    <option value="All">All</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="dietFilter"><i class="fas fa-leaf"></i> Diet:</label>
                <select id="dietFilter">
                    <option value="all">All</option>
                    <option value="veg">Vegetarian</option>
                    <option value="nonveg">Non-Vegetarian</option>
                </select>
            </div>
            <div class="filter-group" style="flex-grow: 2;">
                <label for="searchInput"><i class="fas fa-search"></i> Search:</label>
                <input type="text" id="searchInput" placeholder="Find your favorite dish...">
            </div>
        </div>

        <div class="menu-list" id="menuContainer">
            </div>
    </div>

    <footer>
        <div class="footer-content">
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
            </div>
            <p>&copy; 2025 Foodie AI. All rights reserved.</p>
            <p>Powered by Innovation</p>
        </div>
    </footer>

    <script>
        fetch("food-data.json")
            .then(response => response.json())
            .then(menuData => {
                const menuContainer = document.getElementById('menuContainer');
                const categoryFilter = document.getElementById('categoryFilter');
                const dietFilter = document.getElementById('dietFilter');
                const searchInput = document.getElementById('searchInput');

                // Populate category filter
                const categories = ["All", ...new Set(menuData.map(item => item.category))];
                categories.forEach(cat => {
                    const option = document.createElement('option');
                    option.value = cat;
                    option.textContent = cat;
                    categoryFilter.appendChild(option);
                });

                function renderMenu(items) {
                    menuContainer.innerHTML = '';
                    if (items.length === 0) {
                        menuContainer.innerHTML = `
                            <div class="no-items">
                                <i class="fas fa-sad-tear"></i>
                                <p>No dishes found matching your criteria.</p>
                            </div>
                        `;
                        return;
                    }

                    items.forEach((item, index) => {
                        const menuItem = document.createElement('div');
                        menuItem.classList.add('menu-item');
                        menuItem.style.animationDelay = `${index * 0.08}s`; // Staggered animation

                        const specialOfferBadge = item.price_inr > 150 ? '<div class="special-offer"><i class="fas fa-star"></i> Popular</div>' : '';

                        menuItem.innerHTML = `
                            ${specialOfferBadge}
                            <img src="${item.image}" alt="${item.item}" class="item-image">
                            <div class="item-details">
                                <span class="item-category">${item.category}</span>
                                <div class="item-header">
                                    <h3 class="item-name">${item.item}</h3>
                                    <span class="item-price">₹${item.price_inr}</span>
                                </div>
                                <p class="item-description">${item.description}</p>
                                <div class="diet-label">
                                    <span class="${item.diet === 'veg' ? 'veg-icon fas fa-leaf' : 'nonveg-icon fas fa-drumstick-bite'}"></span>
                                    ${item.diet === 'veg' ? 'Vegetarian' : 'Non-Vegetarian'}
                                </div>
                            </div>
                        `;
                        menuContainer.appendChild(menuItem);
                    });
                }

                function filterMenu() {
                    const category = categoryFilter.value;
                    const diet = dietFilter.value;
                    const searchTerm = searchInput.value.toLowerCase();

                    const filteredItems = menuData.filter(item => {
                        const categoryMatch = category === 'All' || item.category === category;
                        const dietMatch = diet === 'all' || item.diet === diet;
                        const searchMatch = item.item.toLowerCase().includes(searchTerm) || item.description.toLowerCase().includes(searchTerm);
                        return categoryMatch && dietMatch && searchMatch;
                    });
                    renderMenu(filteredItems);
                }

                // Event listeners
                categoryFilter.addEventListener('change', filterMenu);
                dietFilter.addEventListener('change', filterMenu);
                searchInput.addEventListener('input', filterMenu);

                renderMenu(menuData); // Initial rendering
            })
            .catch(error => {
                console.error("Error fetching menu data:", error);
                document.getElementById('menuContainer').innerHTML = `
                    <div class="no-items">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>Failed to load the menu. Please try again later.</p>
                    </div>
                `;
            });
    </script>
</body>
</html>
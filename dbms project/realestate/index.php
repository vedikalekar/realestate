<?php
require_once 'config.php';

// Fetch available properties using VIEW
$query = "SELECT * FROM available_properties_view ORDER BY p_id DESC LIMIT 9";
$result = $conn->query($query);

// Get property statistics using VIEW and AGGREGATE FUNCTIONS
$statsQuery = "SELECT 
    COUNT(*) as total_properties,
    SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
    SUM(CASE WHEN status = 'sold' THEN 1 ELSE 0 END) as sold,
    AVG(price) as avg_price
FROM properties";
$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real Estate Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 100px 0;
            margin-bottom: 50px;
        }
        
        .hero-section h1 {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            margin: 20px 0;
        }
        
        .stat-card i {
            font-size: 3rem;
            color: var(--secondary-color);
            margin-bottom: 15px;
        }
        
        .stat-card h3 {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .property-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            margin-bottom: 30px;
        }
        
        .property-card:hover {
            transform: translateY(-10px);
        }
        
        .property-image {
            height: 250px;
            object-fit: cover;
        }
        
        .property-price {
            color: var(--accent-color);
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .property-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
        }
        
        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .btn-custom {
            background: var(--secondary-color);
            color: white;
            padding: 10px 30px;
            border-radius: 25px;
            border: none;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .btn-custom:hover {
            background: var(--primary-color);
            color: white;
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-home"></i> RealEstate
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="properties.php">Properties</a></li>
                    <?php if (isLoggedIn()): ?>
                        <?php if (isAdmin()): ?>
                            <li class="nav-item"><a class="nav-link" href="admin/dashboard.php">Admin Dashboard</a></li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link" href="user/dashboard.php">My Dashboard</a></li>
                        <?php endif; ?>
                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center">
            <h1>Find Your Dream Property</h1>
            <p class="lead">Discover the best real estate deals in your area</p>
            <a href="properties.php" class="btn btn-custom btn-lg mt-3">Browse Properties</a>
        </div>
    </div>

    <!-- Statistics Section -->
    <div class="container mb-5">
        <div class="row">
            <div class="col-md-4">
                <div class="stat-card">
                    <i class="fas fa-building"></i>
                    <h3><?php echo number_format($stats['total_properties']); ?></h3>
                    <p class="text-muted">Total Properties</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <i class="fas fa-check-circle"></i>
                    <h3><?php echo number_format($stats['available']); ?></h3>
                    <p class="text-muted">Available Now</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <i class="fas fa-dollar-sign"></i>
                    <h3><?php echo number_format($stats['avg_price'], 0); ?></h3>
                    <p class="text-muted">Average Price</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Featured Properties -->
    <div class="container mb-5">
        <h2 class="text-center mb-5">Featured Properties</h2>
        <div class="row">
            <?php while ($property = $result->fetch_assoc()): ?>
            <div class="col-md-4">
                <div class="card property-card">
                    <div class="position-relative">
                        <img src="<?php echo $property['image'] ?: 'images/101_1.jpg'; ?>" 
                             class="card-img-top property-image" 
                             alt="<?php echo htmlspecialchars($property['title']); ?>">
                        <span class="property-badge badge bg-success"><?php echo ucfirst($property['status']); ?></span>
                    </div>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($property['title']); ?></h5>
                        <p class="text-muted">
                            <i class="fas fa-map-marker-alt"></i> 
                            <?php echo htmlspecialchars($property['city'] . ', ' . $property['state']); ?>
                        </p>
                        <p class="property-price">₹<?php echo number_format($property['price'], 2); ?></p>
                        <div class="d-flex justify-content-between text-muted mb-3">
                            <span><i class="fas fa-bed"></i> <?php echo $property['bedrooms']; ?> Beds</span>
                            <span><i class="fas fa-bath"></i> <?php echo $property['bathrooms']; ?> Baths</span>
                            <span><i class="fas fa-ruler-combined"></i> <?php echo $property['area']; ?> sqft</span>
                        </div>
                        <a href="property-details.php?id=<?php echo $property['p_id']; ?>" class="btn btn-custom w-100">
                            View Details
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p>&copy; 2025 Real Estate Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
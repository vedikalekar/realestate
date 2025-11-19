<?php
require_once 'config.php';

// Build search query with JOINs
$whereClause = "WHERE 1=1";
$params = [];
$types = "";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $whereClause .= " AND (p.title LIKE ? OR p.description LIKE ? OR pa.city LIKE ?)";
    $searchTerm = "%" . sanitize($_GET['search']) . "%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sss";
}

if (isset($_GET['type']) && !empty($_GET['type'])) {
    $whereClause .= " AND p.property_type = ?";
    $params[] = sanitize($_GET['type']);
    $types .= "s";
}

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $whereClause .= " AND p.status = ?";
    $params[] = sanitize($_GET['status']);
    $types .= "s";
}

if (isset($_GET['min_price']) && !empty($_GET['min_price'])) {
    $whereClause .= " AND p.price >= ?";
    $params[] = floatval($_GET['min_price']);
    $types .= "d";//used view for minprice
}

if (isset($_GET['max_price']) && !empty($_GET['max_price'])) {
    $whereClause .= " AND p.price <= ?";
    $params[] = floatval($_GET['max_price']);
    $types .= "d";
}

// Complex query with JOINs and GROUP BY
$query = "SELECT 
    p.p_id,
    p.title,
    p.description,
    p.property_type,
    p.status,
    p.price,
    p.area,
    p.bedrooms,
    p.bathrooms,
    p.image,
    pa.address,
    pa.city,
    pa.state,
    GROUP_CONCAT(f.name SEPARATOR ', ') AS features,
    COUNT(DISTINCT pf.f_id) AS feature_count
FROM properties p
LEFT JOIN property_address pa ON p.a_id = pa.a_id
LEFT JOIN property_features pf ON p.p_id = pf.p_id
LEFT JOIN features f ON pf.f_id = f.f_id
$whereClause
GROUP BY p.p_id
ORDER BY pa.city ASC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Properties - Real Estate Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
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
            color: #e74c3c;
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .filter-section {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-home"></i> RealEstate</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link active" href="properties.php">Properties</a></li>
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

    <div class="container my-5">
        <h2 class="mb-4">Browse Properties</h2>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search..." 
                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                </div>
                <div class="col-md-2">
                    <select name="type" class="form-select">
                        <option value="">All Types</option>
                        <option value="house" <?php echo isset($_GET['type']) && $_GET['type'] === 'house' ? 'selected' : ''; ?>>House</option>
                        <option value="apartment" <?php echo isset($_GET['type']) && $_GET['type'] === 'apartment' ? 'selected' : ''; ?>>Apartment</option>
                        <option value="villa" <?php echo isset($_GET['type']) && $_GET['type'] === 'villa' ? 'selected' : ''; ?>>Villa</option>
                        <option value="land" <?php echo isset($_GET['type']) && $_GET['type'] === 'land' ? 'selected' : ''; ?>>Land</option>
                        <option value="commercial" <?php echo isset($_GET['type']) && $_GET['type'] === 'commercial' ? 'selected' : ''; ?>>Commercial</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="available" <?php echo isset($_GET['status']) && $_GET['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                        <option value="sold" <?php echo isset($_GET['status']) && $_GET['status'] === 'sold' ? 'selected' : ''; ?>>Sold</option>
                        <option value="rented" <?php echo isset($_GET['status']) && $_GET['status'] === 'rented' ? 'selected' : ''; ?>>Rented</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" name="min_price" class="form-control" placeholder="Min Price" 
                           value="<?php echo isset($_GET['min_price']) ? htmlspecialchars($_GET['min_price']) : ''; ?>">
                </div>
                <div class="col-md-2">
                    <input type="number" name="max_price" class="form-control" placeholder="Max Price" 
                           value="<?php echo isset($_GET['max_price']) ? htmlspecialchars($_GET['max_price']) : ''; ?>">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
        </div>

        <!-- Properties Grid -->
        <div class="row">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($property = $result->fetch_assoc()): ?>
                <div class="col-md-4">
                    <div class="card property-card">
                        <div class="position-relative">
                            <img src="<?php echo $property['image'] ?: 'images/101_1.jpg'; ?>" 
                                 class="card-img-top property-image" 
                                 alt="<?php echo htmlspecialchars($property['title']); ?>">
                            <span class="badge bg-<?php echo $property['status'] === 'available' ? 'success' : 'warning'; ?> position-absolute top-0 end-0 m-3">
                                <?php echo ucfirst($property['status']); ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($property['title']); ?></h5>
                            <p class="text-muted">
                                <i class="fas fa-map-marker-alt"></i> 
                                <?php echo htmlspecialchars($property['city'] . ', ' . $property['state']); ?>
                            </p>
                            <p class="property-price">₹<?php echo number_format($property['price'], 2); ?></p>
                            <div class="d-flex justify-content-between text-muted mb-3">
                                <span><i class="fas fa-bed"></i> <?php echo $property['bedrooms']; ?></span>
                                <span><i class="fas fa-bath"></i> <?php echo $property['bathrooms']; ?></span>
                                <span><i class="fas fa-ruler-combined"></i> <?php echo $property['area']; ?> sqft</span>
                            </div>
                            <?php if ($property['features']): ?>
                                <p class="text-muted small">
                                    <i class="fas fa-star"></i> <?php echo htmlspecialchars($property['features']); ?>
                                </p>
                            <?php endif; ?>
                            <a href="property-details.php?id=<?php echo $property['p_id']; ?>" class="btn btn-primary w-100">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle"></i> No properties found matching your criteria.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
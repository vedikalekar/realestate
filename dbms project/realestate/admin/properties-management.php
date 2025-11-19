<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Handle property deletion
if (isset($_GET['delete'])) {
    $p_id = intval($_GET['delete']);
    $deleteQuery = "DELETE FROM properties WHERE p_id = ?";
    $stmt = $conn->prepare($deleteQuery);
    $stmt->bind_param("i", $p_id);
    
    if ($stmt->execute()) {
        showAlert('Property deleted successfully!', 'success');
    } else {
        showAlert('Failed to delete property.', 'danger');
    }
    redirect('properties-management.php');
}

// Get all properties with JOIN
$query = "SELECT 
    p.*,
    pa.address,
    pa.city,
    pa.state,
    COUNT(DISTINCT b.b_id) as booking_count,
    GROUP_CONCAT(DISTINCT f.name SEPARATOR ', ') AS features
FROM properties p
LEFT JOIN property_address pa ON p.a_id = pa.a_id
LEFT JOIN bookings b ON p.p_id = b.p_id
LEFT JOIN property_features pf ON p.p_id = pf.p_id
LEFT JOIN features f ON pf.f_id = f.f_id
GROUP BY p.p_id
ORDER BY pa.city DESC";
$properties = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Properties - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 15px 20px;
            border-radius: 10px;
            margin: 5px 0;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        
        .property-img {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar text-white p-4">
                <h4 class="mb-4">
                    <i class="fas fa-user-shield"></i> Admin Portal
                </h4>
                <hr class="bg-white">
                <nav class="nav flex-column">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link active" href="properties-management.php">
                        <i class="fas fa-building"></i> Manage Properties
                    </a>
                    <a class="nav-link" href="bookings-management.php">
                        <i class="fas fa-calendar-check"></i> Manage Bookings
                    </a>
                    <!-- <a class="nav-link" href="users-management.php">
                        <i class="fas fa-users"></i> Manage Users
                    </a> -->
                    <!-- <a class="nav-link" href="reports.php">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a> -->
                    <!-- <a class="nav-link" href="triggers-log.php">
                        <i class="fas fa-database"></i> Triggers Log
                    </a> -->
                    <a class="nav-link" href="../logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>
                        <i class="fas fa-building"></i> Manage Properties
                    </h2>
                    <a href="add-property.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Property
                    </a>
                </div>
                
                <?php displayAlert(); ?>
                
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th>Location</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                        <th>Bookings</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($property = $properties->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <img src="../<?php echo $property['image'] ?: 'images/101_1.jpg'; ?>" 
                                                 class="property-img" alt="Property">
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($property['title']); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-bed"></i> <?php echo $property['bedrooms']; ?> | 
                                                <i class="fas fa-bath"></i> <?php echo $property['bathrooms']; ?> | 
                                                <?php echo $property['area']; ?> sqft
                                            </small>
                                        </td>
                                        <td><?php echo ucfirst($property['property_type']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($property['city']); ?>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($property['state']); ?></small>
                                        </td>
                                        <td>
                                            <strong class="text-success">
                                                ₹<?php echo number_format($property['price'], 2); ?>
                                            </strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $property['status'] === 'available' ? 'success' : 
                                                     ($property['status'] === 'sold' ? 'danger' : 'warning'); 
                                            ?>">
                                                <?php echo ucfirst($property['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo $property['booking_count']; ?> bookings
                                            </span>
                                        </td>
                                        <td>
                                            <a href="edit-property.php?id=<?php echo $property['p_id']; ?>" 
                                               class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="../property-details.php?id=<?php echo $property['p_id']; ?>" 
                                               class="btn btn-sm btn-info" title="View" target="_blank">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?delete=<?php echo $property['p_id']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this property?')"
                                               title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
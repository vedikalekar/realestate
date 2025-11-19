<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get comprehensive statistics using AGGREGATE FUNCTIONS and JOINs
$statsQuery = "SELECT 
    (SELECT COUNT(*) FROM properties) as total_properties,
    (SELECT COUNT(*) FROM properties WHERE status = 'available') as available_properties,
    (SELECT COUNT(*) FROM bookings) as total_bookings,
    (SELECT COUNT(*) FROM bookings WHERE status = 'pending') as pending_bookings,
    (SELECT COUNT(*) FROM users WHERE user_type = 'user') as total_users,
    (SELECT AVG(price) FROM properties) as avg_property_price,
    (SELECT SUM(price) FROM properties WHERE status = 'sold') as total_sales,
    (SELECT COUNT(DISTINCT city) FROM property_address) as total_cities";
$stats = $conn->query($statsQuery)->fetch_assoc();

// Get recent bookings with JOIN
$recentBookingsQuery = "SELECT 
    b.*,
    u.full_name,
    p.title as property_title,
    p.price,
    pa.city
FROM bookings b
JOIN users u ON b.u_id = u.u_id
JOIN properties p ON b.p_id = p.p_id
JOIN property_address pa ON p.a_id = pa.a_id
ORDER BY b.booking_date DESC
LIMIT 5";
$recentBookings = $conn->query($recentBookingsQuery);

// Get property statistics by type using GROUP BY
$propertyTypeStats = "SELECT 
    property_type,
    COUNT(*) as count,
    AVG(price) as avg_price,
    SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available
FROM properties
GROUP BY property_type";
$typeStats = $conn->query($propertyTypeStats);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Real Estate</title>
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
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border-left: 5px solid;
        }
        
        .stat-card.primary { border-left-color: #3498db; }
        .stat-card.success { border-left-color: #2ecc71; }
        .stat-card.warning { border-left-color: #f39c12; }
        .stat-card.danger { border-left-color: #e74c3c; }
        
        .stat-card i {
            font-size: 2.5rem;
            opacity: 0.7;
        }
        
        .stat-card h3 {
            font-size: 2rem;
            font-weight: bold;
            margin: 10px 0;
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
                <p class="text-white-50">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                <hr class="bg-white">
                <nav class="nav flex-column">
                    <a class="nav-link active" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link" href="properties-management.php">
                        <i class="fas fa-building"></i> Manage Properties
                    </a>
                    <a class="nav-link" href="bookings-management.php">
                        <i class="fas fa-calendar-check"></i> Manage Bookings
                    </a>
                    <!-- <a class="nav-link" href="users-management.php">
                        <i class="fas fa-users"></i> Manage Users
                    </a> -->
                    <!-- <a class="nav-link" href="reports.php">
                        <i class="fas fa-chart-bar"></i> Reports & Analytics
                    </a> -->
                    <!-- <a class="nav-link" href="triggers-log.php">
                        <i class="fas fa-database"></i> Triggers Log
                    </a> -->
                    <a class="nav-link" href="../index.php">
                        <i class="fas fa-home"></i> View Website
                    </a>
                    <a class="nav-link" href="../logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2 class="mb-4">
                    <i class="fas fa-chart-line"></i> Admin Dashboard
                </h2>
                <?php displayAlert(); ?>
                
                <!-- Statistics Grid -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card primary">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Properties</p>
                                    <h3 class="text-primary"><?php echo $stats['total_properties']; ?></h3>
                                    <small class="text-success">
                                        <i class="fas fa-arrow-up"></i> 
                                        <?php echo $stats['available_properties']; ?> Available
                                    </small>
                                </div>
                                <i class="fas fa-building text-primary"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="stat-card success">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Bookings</p>
                                    <h3 class="text-success"><?php echo $stats['total_bookings']; ?></h3>
                                    <small class="text-warning">
                                        <i class="fas fa-clock"></i> 
                                        <?php echo $stats['pending_bookings']; ?> Pending
                                    </small>
                                </div>
                                <i class="fas fa-calendar-check text-success"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="stat-card warning">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Users</p>
                                    <h3 class="text-warning"><?php echo $stats['total_users']; ?></h3>
                                    <small class="text-muted">Registered Users</small>
                                </div>
                                <i class="fas fa-users text-warning"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="stat-card danger">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Avg Price</p>
                                    <h3 class="text-danger">₹<?php echo number_format($stats['avg_property_price'], 0); ?></h3>
                                    <small class="text-muted">Per Property</small>
                                </div>
                                <!-- <i class="fas fa-dollar-sign text-danger"></i> -->
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Property Type Statistics -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-chart-pie"></i> Properties by Type
                                </h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Type</th>
                                            <th>Total</th>
                                            <th>Available</th>
                                            <th>Avg Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($type = $typeStats->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo ucfirst($type['property_type']); ?></td>
                                            <td><span class="badge bg-primary"><?php echo $type['count']; ?></span></td>
                                            <td><span class="badge bg-success"><?php echo $type['available']; ?></span></td>
                                            <td>₹<?php echo number_format($type['avg_price'], 0); ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Bookings -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-clock"></i> Recent Bookings
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if ($recentBookings->num_rows > 0): ?>
                                    <div class="list-group list-group-flush">
                                        <?php while ($booking = $recentBookings->fetch_assoc()): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($booking['property_title']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($booking['full_name']); ?>
                                                    </small>
                                                </div>
                                                <div class="text-end">
                                                    <span class="badge bg-<?php 
                                                        echo $booking['status'] === 'confirmed' ? 'success' : 
                                                             ($booking['status'] === 'pending' ? 'warning' : 'danger'); 
                                                    ?>">
                                                        <?php echo ucfirst($booking['status']); ?>
                                                    </span>
                                                    <br>
                                                    <!-- <small class="text-muted">
                                                        <?php echo date('M d', strtotime($booking['booking_date'])); ?>
                                                    </small> -->
                                                </div>
                                            </div>
                                        </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted text-center">No recent bookings</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-12">
                        <h4 class="mb-3">Quick Actions</h4>
                    </div>
                    <div class="col-md-3">
                        <a href="add-property.php" class="btn btn-primary w-100 p-3">
                            <i class="fas fa-plus-circle fa-2x d-block mb-2"></i>
                            Add New Property
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="bookings-management.php" class="btn btn-success w-100 p-3">
                            <i class="fas fa-check-circle fa-2x d-block mb-2"></i>
                            Manage Bookings
                        </a>
                    </div>
                    <!-- <div class="col-md-3">
                        <a href="reports.php" class="btn btn-info w-100 p-3">
                            <i class="fas fa-chart-bar fa-2x d-block mb-2"></i>
                            View Reports
                        </a>
                    </div> -->
                    <!-- <div class="col-md-3">
                        <a href="triggers-log.php" class="btn btn-warning w-100 p-3">
                            <i class="fas fa-database fa-2x d-block mb-2"></i>
                            Triggers Log
                        </a>
                    </div> -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
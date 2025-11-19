<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Use VIEWS and AGGREGATE FUNCTIONS for comprehensive reports

// Report 1: Properties by City (using VIEW)
$citiesQuery = "SELECT * FROM properties_by_city_view ORDER BY total_properties DESC";
$cities = $conn->query($citiesQuery);

// Report 2: Property Statistics (using VIEW)
$propertyStats = "SELECT * FROM property_statistics_view ORDER BY property_type, status";
$stats = $conn->query($propertyStats);

// Report 3: Revenue Analysis using AGGREGATE FUNCTIONS
$revenueQuery = "SELECT 
    property_type,
    COUNT(*) as total_properties,
    SUM(CASE WHEN status = 'sold' THEN price ELSE 0 END) as total_revenue,
    AVG(CASE WHEN status = 'sold' THEN price ELSE NULL END) as avg_sale_price,
    SUM(CASE WHEN status = 'sold' THEN 1 ELSE 0 END) as properties_sold
FROM properties
GROUP BY property_type
HAVING properties_sold > 0";
$revenue = $conn->query($revenueQuery);

// Report 4: Monthly Booking Trends using AGGREGATE FUNCTIONS
$monthlyBookings = "SELECT 
    DATE_FORMAT(booking_date, '%Y-%m') as month,
    COUNT(*) as total_bookings,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
FROM bookings
GROUP BY DATE_FORMAT(booking_date, '%Y-%m')
ORDER BY month DESC
LIMIT 6";
$monthly = $conn->query($monthlyBookings);

// Report 5: Top Properties by Bookings using JOINS and GROUP BY
$topProperties = "SELECT 
    p.title,
    p.property_type,
    p.price,
    pa.city,
    COUNT(b.b_id) as booking_count,
    SUM(CASE WHEN b.status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_bookings
FROM properties p
LEFT JOIN bookings b ON p.p_id = b.p_id
LEFT JOIN property_address pa ON p.a_id = pa.a_id
GROUP BY p.p_id
HAVING booking_count > 0
ORDER BY booking_count DESC
LIMIT 10";
$topProps = $conn->query($topProperties);

// Report 6: User Activity using AGGREGATE FUNCTIONS
$userActivity = "SELECT 
    u.full_name,
    u.email,
    COUNT(b.b_id) as total_bookings,
    SUM(CASE WHEN b.status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
    MAX(b.booking_date) as last_booking
FROM users u
LEFT JOIN bookings b ON u.u_id = b.u_id
WHERE u.user_type = 'user'
GROUP BY u.u_id
HAVING total_bookings > 0
ORDER BY total_bookings DESC
LIMIT 10";
$userAct = $conn->query($userActivity);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Admin</title>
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
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        
        .report-card {
            border-left: 4px solid #3498db;
            margin-bottom: 20px;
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
                    <a class="nav-link" href="properties-management.php">
                        <i class="fas fa-building"></i> Manage Properties
                    </a>
                    <a class="nav-link" href="bookings-management.php">
                        <i class="fas fa-calendar-check"></i> Manage Bookings
                    </a>
                    <!-- <a class="nav-link" href="users-management.php">
                        <i class="fas fa-users"></i> Manage Users
                    </a> -->
                    <!-- <a class="nav-link active" href="reports.php">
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
                <h2 class="mb-4">
                    <i class="fas fa-chart-bar"></i> Reports & Analytics
                </h2>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> <strong>Note:</strong> 
                    These reports use SQL VIEWS, JOINS, and AGGREGATE FUNCTIONS (COUNT, SUM, AVG, GROUP BY, HAVING) 
                    to provide comprehensive analytics.
                </div>
                
                <!-- Report 1: Properties by City -->
                <div class="card report-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-map-marker-alt"></i> Properties by City 
                            <!-- (Using VIEW) -->
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>City</th>
                                        <th>State</th>
                                        <th>Total Properties</th>
                                        <th>Available</th>
                                        <th>Avg Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($city = $cities->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($city['city']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($city['state']); ?></td>
                                        <td><span class="badge bg-primary"><?php echo $city['total_properties']; ?></span></td>
                                        <td><span class="badge bg-success"><?php echo $city['available_count']; ?></span></td>
                                        <td>$<?php echo number_format($city['avg_price'], 2); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Report 2: Property Statistics -->
                <div class="card report-card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-pie"></i> Property Statistics by Type & status
                             <!-- (Using VIEW) -->
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Property Type</th>
                                        <th>Status</th>
                                        <th>Count</th>
                                        <th>Avg Price</th>
                                        <th>Min Price</th>
                                        <th>Max Price</th>
                                        <th>Total Area</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($stat = $stats->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo ucfirst($stat['property_type']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $stat['status'] === 'available' ? 'success' : 
                                                     ($stat['status'] === 'sold' ? 'danger' : 'warning'); 
                                            ?>">
                                                <?php echo ucfirst($stat['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $stat['total_properties']; ?></td>
                                        <td>$<?php echo number_format($stat['avg_price'], 0); ?></td>
                                        <td>$<?php echo number_format($stat['min_price'], 0); ?></td>
                                        <td>$<?php echo number_format($stat['max_price'], 0); ?></td>
                                        <td><?php echo number_format($stat['total_area'], 0); ?> sqft</td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Report 3: Revenue Analysis -->
                <div class="card report-card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="fas fa-dollar-sign"></i> Revenue Analysis by Property Type 
                            <!-- (Using AGGREGATE FUNCTIONS) -->
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Property Type</th>
                                        <th>Properties Sold</th>
                                        <th>Total Revenue</th>
                                        <th>Avg Sale Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $totalRevenue = 0;
                                    while ($rev = $revenue->fetch_assoc()): 
                                        $totalRevenue += $rev['total_revenue'];
                                    ?>
                                    <tr>
                                        <td><?php echo ucfirst($rev['property_type']); ?></td>
                                        <td><span class="badge bg-info"><?php echo $rev['properties_sold']; ?></span></td>
                                        <td><strong class="text-success">$<?php echo number_format($rev['total_revenue'], 2); ?></strong></td>
                                        <td>$<?php echo number_format($rev['avg_sale_price'], 2); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                    <tr class="table-info">
                                        <td colspan="2"><strong>TOTAL REVENUE</strong></td>
                                        <td colspan="2"><strong class="text-success">$<?php echo number_format($totalRevenue, 2); ?></strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Report 4: Monthly Booking Trends -->
                <div class="card report-card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-alt"></i> Monthly Booking Trends
                             <!-- (Using GROUP BY & AGGREGATE FUNCTIONS) -->
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th>Total Bookings</th>
                                        <th>Confirmed</th>
                                        <th>Pending</th>
                                        <th>Cancelled</th>
                                        <th>Confirmation Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($mon = $monthly->fetch_assoc()): 
                                        $confRate = $mon['total_bookings'] > 0 ? 
                                                    ($mon['confirmed'] / $mon['total_bookings'] * 100) : 0;
                                    ?>
                                    <tr>
                                        <td><?php echo date('F Y', strtotime($mon['month'] . '-01')); ?></td>
                                        <td><span class="badge bg-primary"><?php echo $mon['total_bookings']; ?></span></td>
                                        <td><span class="badge bg-success"><?php echo $mon['confirmed']; ?></span></td>
                                        <td><span class="badge bg-warning"><?php echo $mon['pending']; ?></span></td>
                                        <td><span class="badge bg-danger"><?php echo $mon['cancelled']; ?></span></td>
                                        <td><?php echo number_format($confRate, 1); ?>%</td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Report 5: Top Properties -->
                <div class="card report-card">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-trophy"></i> Top 10 Most Booked properties
                             <!-- (Using JOINS & GROUP BY) -->
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Property</th>
                                        <th>Type</th>
                                        <th>Location</th>
                                        <th>Price</th>
                                        <th>Total Bookings</th>
                                        <th>Confirmed</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $rank = 1;
                                    while ($prop = $topProps->fetch_assoc()): 
                                    ?>
                                    <tr>
                                        <td>
                                            <?php if ($rank <= 3): ?>
                                                <i class="fas fa-medal text-<?php echo $rank === 1 ? 'warning' : ($rank === 2 ? 'secondary' : 'danger'); ?>"></i>
                                            <?php endif; ?>
                                            <?php echo $rank++; ?>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($prop['title']); ?></strong></td>
                                        <td><?php echo ucfirst($prop['property_type']); ?></td>
                                        <td><?php echo htmlspecialchars($prop['city']); ?></td>
                                        <td>$<?php echo number_format($prop['price'], 0); ?></td>
                                        <td><span class="badge bg-primary"><?php echo $prop['booking_count']; ?></span></td>
                                        <td><span class="badge bg-success"><?php echo $prop['confirmed_bookings']; ?></span></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Report 6: User Activity -->
                <div class="card report-card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-users"></i> Top 10 Most Active users
                             <!-- (Using JOINS & AGGREGATE FUNCTIONS) -->
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Email</th>
                                        <th>Total Bookings</th>
                                        <th>Confirmed</th>
                                        <th>Last Booking</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($user = $userAct->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($user['full_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><span class="badge bg-primary"><?php echo $user['total_bookings']; ?></span></td>
                                        <td><span class="badge bg-success"><?php echo $user['confirmed']; ?></span></td>
                                        <td><?php echo date('M d, Y', strtotime($user['last_booking'])); ?></td>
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
<?php
require_once '../config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('../login.php');
}

// Get user statistics using AGGREGATE FUNCTIONS
$statsQuery = "SELECT 
    COUNT(*) as total_bookings,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_bookings,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_bookings,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_bookings
FROM bookings 
WHERE u_id = ?";
$stmt = $conn->prepare($statsQuery);
$stmt->bind_param("i", $_SESSION['u_id']);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Get user bookings using JOINs
$bookingsQuery = "SELECT 
    b.b_id,
    b.booking_date,
    b.status as booking_status,
    b.created_at,
    p.title as property_title,
    p.property_type,
    p.price,
    p.image,
    pa.city,
    pa.state
FROM bookings b
JOIN properties p ON b.p_id = p.p_id
LEFT JOIN property_address pa ON p.a_id = pa.a_id
WHERE b.u_id = ? 
ORDER BY b.created_at DESC";
$stmt = $conn->prepare($bookingsQuery);
$stmt->bind_param("i", $_SESSION['u_id']);
$stmt->execute();
$bookings = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Real Estate</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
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
        }
        
        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .stat-card h3 {
            font-size: 2rem;
            font-weight: bold;
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar text-white p-4">
                <h4 class="mb-4">
                    <i class="fas fa-user-circle"></i> User Portal
                </h4>
                <p class="text-white-50">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                <hr class="bg-white">
                <nav class="nav flex-column">
                    <a class="nav-link active" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link" href="my-bookings.php">
                        <i class="fas fa-calendar-check"></i> My Bookings
                    </a>
                    <a class="nav-link" href="../properties.php">
                        <i class="fas fa-building"></i> Browse Properties
                    </a>
                    <a class="nav-link" href="../index.php">
                        <i class="fas fa-home"></i> Home
                    </a>
                    <a class="nav-link" href="../logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2 class="mb-4">Dashboard Overview</h2>
                <?php displayAlert(); ?>
                
                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card text-center text-primary">
                            <i class="fas fa-calendar-check"></i>
                            <h3><?php echo $stats['total_bookings']; ?></h3>
                            <p class="text-muted mb-0">Total Bookings</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center text-warning">
                            <i class="fas fa-clock"></i>
                            <h3><?php echo $stats['pending_bookings']; ?></h3>
                            <p class="text-muted mb-0">Pending</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center text-success">
                            <i class="fas fa-check-circle"></i>
                            <h3><?php echo $stats['confirmed_bookings']; ?></h3>
                            <p class="text-muted mb-0">Confirmed</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center text-danger">
                            <i class="fas fa-times-circle"></i>
                            <h3><?php echo $stats['cancelled_bookings']; ?></h3>
                            <p class="text-muted mb-0">Cancelled</p>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Bookings -->
                <div class="card mt-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-list"></i> Recent Bookings
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($bookings->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Property</th>
                                            <th>Location</th>
                                            <th>Price</th>
                                            <th>Booking Date</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($booking = $bookings->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($booking['property_title']); ?></strong><br>
                                                <small class="text-muted"><?php echo ucfirst($booking['property_type']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($booking['city']); ?></td>
                                            <td>$<?php echo number_format($booking['price'], 2); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $booking['booking_status'] === 'confirmed' ? 'success' : 
                                                         ($booking['booking_status'] === 'pending' ? 'warning' : 'danger'); 
                                                ?>">
                                                    <?php echo ucfirst($booking['booking_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="booking-details.php?id=<?php echo $booking['b_id']; ?>" 
                                                   class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> You haven't made any bookings yet. 
                                <a href="../properties.php">Browse properties</a> to get started.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
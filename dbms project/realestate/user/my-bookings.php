<?php
require_once '../config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('../login.php');
}

// Handle booking cancellation
if (isset($_GET['cancel']) && isset($_GET['id'])) {
    $b_id = intval($_GET['id']);
    
    // Verify booking belongs to current user
    $verifyQuery = "SELECT b_id FROM bookings WHERE b_id = ? AND u_id = ?";
    $stmt = $conn->prepare($verifyQuery);
    $stmt->bind_param("ii", $b_id, $_SESSION['u_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $updateQuery = "UPDATE bookings SET status = 'cancelled' WHERE b_id = ? AND u_id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("ii", $b_id, $_SESSION['u_id']);
        
        if ($stmt->execute()) {
            showAlert('Booking cancelled successfully!', 'success');
        } else {
            showAlert('Failed to cancel booking.', 'danger');
        }
    } else {
        showAlert('Invalid booking or unauthorized access.', 'danger');
    }
    redirect('my-bookings.php');
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$search_term = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query with filters using JOINs
$whereClause = "WHERE b.u_id = ?";
$params = [$_SESSION['u_id']];
$types = "i";

if (!empty($status_filter)) {
    $whereClause .= " AND b.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search_term)) {
    $whereClause .= " AND (p.title LIKE ? OR pa.city LIKE ?)";
    $searchPattern = "%" . $search_term . "%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $types .= "ss";
}

// Get user bookings with filters using JOINs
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
$whereClause 
ORDER BY b.created_at DESC";
$stmt = $conn->prepare($bookingsQuery);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$bookings = $stmt->get_result();

// Get statistics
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Real Estate</title>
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
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            text-align: center;
        }
        
        .stat-card i {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .stat-card h4 {
            font-size: 1.8rem;
            font-weight: bold;
            margin: 0;
        }
        
        .booking-card {
            border-left: 4px solid #3498db;
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        
        .booking-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .booking-card.pending {
            border-left-color: #ffc107;
        }
        
        .booking-card.confirmed {
            border-left-color: #28a745;
        }
        
        .booking-card.cancelled {
            border-left-color: #dc3545;
        }
        
        .property-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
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
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link active" href="my-bookings.php">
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
                <h2 class="mb-4">
                    <i class="fas fa-calendar-check"></i> My Bookings
                </h2>
                <?php displayAlert(); ?>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card text-primary">
                            <i class="fas fa-calendar-check"></i>
                            <h4><?php echo $stats['total_bookings']; ?></h4>
                            <p class="text-muted mb-0">Total Bookings</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-warning">
                            <i class="fas fa-clock"></i>
                            <h4><?php echo $stats['pending_bookings']; ?></h4>
                            <p class="text-muted mb-0">Pending</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-success">
                            <i class="fas fa-check-circle"></i>
                            <h4><?php echo $stats['confirmed_bookings']; ?></h4>
                            <p class="text-muted mb-0">Confirmed</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-danger">
                            <i class="fas fa-times-circle"></i>
                            <h4><?php echo $stats['cancelled_bookings']; ?></h4>
                            <p class="text-muted mb-0">Cancelled</p>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Search Property</label>
                                <input type="text" name="search" class="form-control" 
                                       placeholder="Search by property name or city..." 
                                       value="<?php echo htmlspecialchars($search_term); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Filter by Status</label>
                                <select name="status" class="form-control">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter"></i> Apply Filters
                                </button>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <a href="my-bookings.php" class="btn btn-secondary w-100">
                                    <i class="fas fa-redo"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Bookings List -->
                <?php if ($bookings->num_rows > 0): ?>
                    <div class="row">
                        <?php while ($booking = $bookings->fetch_assoc()): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card booking-card <?php echo $booking['booking_status']; ?>">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <?php if (!empty($booking['image'])): ?>
                                                <img src="../<?php echo htmlspecialchars($booking['image']); ?>" 
                                                     alt="Property Image" class="property-image">
                                            <?php else: ?>
                                                <div class="property-image bg-light d-flex align-items-center justify-content-center">
                                                    <i class="fas fa-home fa-3x text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-8">
                                            <h5 class="card-title">
                                                <?php echo htmlspecialchars($booking['property_title']); ?>
                                            </h5>
                                            <p class="text-muted mb-2">
                                                <i class="fas fa-tag"></i> <?php echo ucfirst($booking['property_type']); ?>
                                            </p>
                                            <p class="mb-2">
                                                <i class="fas fa-map-marker-alt text-danger"></i> 
                                                <?php echo htmlspecialchars($booking['city']); ?>
                                            </p>
                                            <p class="mb-2">
                                                <i class="fas fa-dollar-sign text-success"></i> 
                                                <strong>$<?php echo number_format($booking['price'], 2); ?></strong>
                                            </p>
                                            <p class="mb-2">
                                                <i class="fas fa-calendar"></i> 
                                                Booking Date: <strong><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></strong>
                                            </p>
                                            <p class="mb-2">
                                                <i class="fas fa-clock"></i> 
                                                Created: <?php echo date('M d, Y H:i', strtotime($booking['created_at'])); ?>
                                            </p>
                                            <div class="mt-3">
                                                <span class="badge bg-<?php 
                                                    echo $booking['booking_status'] === 'confirmed' ? 'success' : 
                                                         ($booking['booking_status'] === 'pending' ? 'warning' : 'danger'); 
                                                ?> fs-6">
                                                    <?php echo ucfirst($booking['booking_status']); ?>
                                                </span>
                                            </div>
                                            <div class="mt-3">
                                                <a href="booking-details.php?id=<?php echo $booking['b_id']; ?>" 
                                                   class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i> View Details
                                                </a>
                                                <?php if ($booking['booking_status'] === 'pending'): ?>
                                                    <a href="?cancel=1&id=<?php echo $booking['b_id']; ?>" 
                                                       class="btn btn-sm btn-danger"
                                                       onclick="return confirm('Are you sure you want to cancel this booking?');">
                                                        <i class="fas fa-times"></i> Cancel
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <!-- Table View (Alternative) -->
                    <div class="card mt-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-table"></i> Bookings Table View
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Booking ID</th>
                                            <th>Property</th>
                                            <th>Type</th>
                                            <th>Location</th>
                                            <th>Price</th>
                                            <th>Booking Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        // Reset result pointer
                                        $bookings->data_seek(0);
                                        while ($booking = $bookings->fetch_assoc()): 
                                        ?>
                                        <tr>
                                            <td>#<?php echo $booking['b_id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($booking['property_title']); ?></strong>
                                            </td>
                                            <td><?php echo ucfirst($booking['property_type']); ?></td>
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
                                                <?php if ($booking['booking_status'] === 'pending'): ?>
                                                    <a href="?cancel=1&id=<?php echo $booking['b_id']; ?>" 
                                                       class="btn btn-sm btn-danger"
                                                       onclick="return confirm('Are you sure you want to cancel this booking?');">
                                                        <i class="fas fa-times"></i> Cancel
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                            <h4>No Bookings Found</h4>
                            <p class="text-muted">
                                <?php if (!empty($status_filter) || !empty($search_term)): ?>
                                    No bookings match your current filters. 
                                    <a href="my-bookings.php">Clear filters</a> to see all bookings.
                                <?php else: ?>
                                    You haven't made any bookings yet. 
                                    <a href="../properties.php">Browse properties</a> to get started.
                                <?php endif; ?>
                            </p>
                            <a href="../properties.php" class="btn btn-primary mt-3">
                                <i class="fas fa-building"></i> Browse Properties
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


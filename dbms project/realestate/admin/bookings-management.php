<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Handle status update - TRIGGER will fire here
if (isset($_POST['update_status'])) {
    $b_id = intval($_POST['b_id']);
    $new_status = sanitize($_POST['status']);
    $old_status = sanitize($_POST['old_status']);
    
    $updateQuery = "UPDATE bookings SET status = ? WHERE b_id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("si", $new_status, $b_id);
    
    if ($stmt->execute()) {
        if ($new_status === 'confirmed' && $old_status !== 'confirmed') {
            echo "<script>alert('🎯 Trigger Fired! Property status updated to RENTED when booking was confirmed.');</script>";
            showAlert('Booking confirmed! Property status automatically updated to RENTED (Trigger executed).', 'success');
        } else {
            showAlert('Booking status updated successfully!', 'success');
        }
    } else {
        showAlert('Failed to update booking status.', 'danger');
    }
}

// Handle booking deletion
if (isset($_GET['delete'])) {
    $b_id = intval($_GET['delete']);
    $deleteQuery = "DELETE FROM bookings WHERE b_id = ?";
    $stmt = $conn->prepare($deleteQuery);
    $stmt->bind_param("i", $b_id);
    
    if ($stmt->execute()) {
        showAlert('Booking deleted successfully!', 'success');
    } else {
        showAlert('Failed to delete booking.', 'danger');
    }
    redirect('bookings-management.php');
}

// Get all bookings with JOINs and AGGREGATE functions
$query = "SELECT 
    b.*,
    u.full_name as user_name,
    u.email as user_email,
    u.phone as user_phone,
    p.title as property_title,
    p.price,
    p.property_type,
    p.status as property_status,
    pa.address,
    pa.city,
    pa.state
FROM bookings b
JOIN users u ON b.u_id = u.u_id
JOIN properties p ON b.p_id = p.p_id
JOIN property_address pa ON p.a_id = pa.a_id
ORDER BY b.booking_date DESC";
$bookings = $conn->query($query);

// Get booking statistics using AGGREGATE functions
$statsQuery = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
FROM bookings";
$stats = $conn->query($statsQuery)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin</title>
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
        
        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
                    <a class="nav-link active" href="bookings-management.php">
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
                <h2 class="mb-4">
                    <i class="fas fa-calendar-check"></i> Manage Bookings
                </h2>
                
                <?php displayAlert(); ?>
                
                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-box text-center">
                            <h3 class="text-primary"><?php echo $stats['total']; ?></h3>
                            <p class="mb-0">Total Bookings</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box text-center">
                            <h3 class="text-warning"><?php echo $stats['pending']; ?></h3>
                            <p class="mb-0">Pending</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box text-center">
                            <h3 class="text-success"><?php echo $stats['confirmed']; ?></h3>
                            <p class="mb-0">Confirmed</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box text-center">
                            <h3 class="text-danger"><?php echo $stats['cancelled']; ?></h3>
                            <p class="mb-0">Cancelled</p>
                        </div>
                    </div>
                </div>
                
                <!-- Trigger Info Alert -->
                <div class="alert alert-info">
                    <strong><i class="fas fa-bolt"></i> Trigger Active:</strong> 
                    When you confirm a booking, the property status will automatically be updated to "RENTED" by the database trigger.
                </div>
                
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Customer</th>
                                        <th>Property</th>
                                        <th>Location</th>
                                        <th>Price</th>
                                        <th>Booking Date</th>
                                        <th>Property Status</th>
                                        <th>Booking Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($booking = $bookings->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $booking['b_id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($booking['user_name']); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($booking['email']); ?>
                                                <br>
                                                <i class="fas fa-phone"></i> <?php echo htmlspecialchars($booking['phone']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($booking['property_title']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo ucfirst($booking['property_type']); ?></small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($booking['city']); ?>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($booking['state']); ?></small>
                                        </td>
                                        <td>
                                            <strong class="text-success">
                                                ₹<?php echo number_format($booking['price'], 2); ?>
                                            </strong>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $booking['property_status'] === 'available' ? 'success' : 
                                                     ($booking['property_status'] === 'sold' ? 'danger' : 'warning'); 
                                            ?>">
                                                <?php echo ucfirst($booking['property_status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="b_id" value="<?php echo $booking['b_id']; ?>">
                                                <input type="hidden" name="old_status" value="<?php echo $booking['status']; ?>">
                                                <select name="status" class="form-select form-select-sm" 
                                                        onchange="if(this.value === 'confirmed' && '<?php echo $booking['status']; ?>' !== 'confirmed') { if(confirm('Confirming this booking will trigger an automatic update of the property status to RENTED. Continue?')) { this.form.submit(); } else { this.value='<?php echo $booking['status']; ?>'; } } else { this.form.submit(); }">
                                                    <option value="pending" <?php echo $booking['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="confirmed" <?php echo $booking['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                    <option value="cancelled" <?php echo $booking['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                        </td>
                                        <td>
                                            <a href="?delete=<?php echo $booking['b_id']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this booking?')">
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
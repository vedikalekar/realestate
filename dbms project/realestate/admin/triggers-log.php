<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Show all triggers in the database
$triggersQuery = "SHOW TRIGGERS";
$triggers = $conn->query($triggersQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Triggers Log - Admin</title>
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
        
        .trigger-card {
            border-left: 4px solid #3498db;
            margin-bottom: 15px;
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
                    <a class="nav-link" href="users-management.php">
                        <i class="fas fa-users"></i> Manage Users
                    </a>
                    <a class="nav-link" href="reports.php">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                    <a class="nav-link active" href="triggers-log.php">
                        <i class="fas fa-database"></i> Triggers Log
                    </a>
                    <a class="nav-link" href="../logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2 class="mb-4">
                    <i class="fas fa-database"></i> Database Triggers & Logs
                </h2>
                
                <!-- Active Triggers -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt"></i> Active Database Triggers
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php while ($trigger = $triggers->fetch_assoc()): ?>
                        <div class="card trigger-card">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="fas fa-bolt text-warning"></i> 
                                    <?php echo htmlspecialchars($trigger['Trigger']); ?>
                                </h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="mb-1">
                                            <strong>Table:</strong> <?php echo htmlspecialchars($trigger['Table']); ?>
                                        </p>
                                        <p class="mb-1">
                                            <strong>Event:</strong> 
                                            <span class="badge bg-info"><?php echo htmlspecialchars($trigger['Event']); ?></span>
                                        </p>
                                        <p class="mb-0">
                                            <strong>Timing:</strong> 
                                            <span class="badge bg-success"><?php echo htmlspecialchars($trigger['Timing']); ?></span>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-0">
                                            <strong>Statement:</strong>
                                        </p>
                                        <pre class="bg-light p-2 mt-1 small"><?php echo htmlspecialchars(substr($trigger['Statement'], 0, 200)) . '...'; ?></pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                        
                        <div class="alert alert-info mt-3">
                            <h6><i class="fas fa-info-circle"></i> Trigger Descriptions:</h6>
                            <ul class="mb-0">
                                <li><strong>before_booking_insert:</strong> Prevents booking if property is not available</li>
                                <li><strong>after_booking_update:</strong> Automatically updates property status to "RENTED" when booking is confirmed</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Trigger Test Section -->
                <div class="card mt-4">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0">
                            <i class="fas fa-vial"></i> Test Triggers
                        </h5>
                    </div>
                    <div class="card-body">
                        <p>To test the triggers, try the following actions:</p>
                        <ol>
                            <li>
                                <strong>Booking Confirmation Trigger:</strong> 
                                Go to <a href="bookings-management.php">Manage Bookings</a> 
                                and change a booking status from "Pending" to "Confirmed". 
                                The property status will automatically update to "RENTED".
                            </li>
                            <li>
                                <strong>Booking Prevention Trigger:</strong> 
                                Try to book a property that is marked as "Sold" or "Rented". 
                                The trigger will prevent the booking.
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
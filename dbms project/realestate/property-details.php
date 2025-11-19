<?php
require_once 'config.php';

$property_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Complex JOIN query to get all property details
$query = "SELECT 
    p.*,
    pa.address,
    pa.city,
    pa.state,
    GROUP_CONCAT(DISTINCT f.name SEPARATOR ', ') AS features,
    COUNT(DISTINCT b.b_id) AS booking_count
FROM properties p
LEFT JOIN property_address pa ON p.a_id = pa.a_id
LEFT JOIN property_features pf ON p.p_id = pf.p_id
LEFT JOIN features f ON pf.f_id = f.f_id
LEFT JOIN bookings b ON p.p_id = b.p_id
WHERE p.p_id = ?
GROUP BY p.p_id";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $property_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    redirect('properties.php');
}

$property = $result->fetch_assoc();

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $booking_date = sanitize($_POST['booking_date']);
    
    // Check if property is available before booking
    if ($property['status'] !== 'available') {
        showAlert('Sorry, this property is not available for booking.', 'danger');
    } else {
        // Insert booking - trigger will fire here
        $insertQuery = "INSERT INTO bookings (p_id, u_id, name, email, phone, booking_date, status) 
                        VALUES (?, ?, ?, ?, ?, ?, 'pending')";
        $stmt = $conn->prepare($insertQuery);
        $stmt->bind_param("iissss", $property_id, $_SESSION['u_id'], $name, $email, $phone, $booking_date);
        
        try {
            if ($stmt->execute()) {
                echo "<script>alert('🎉 Booking submitted successfully! Trigger executed: New booking created.');</script>";
                showAlert('Booking submitted successfully! We will contact you soon.', 'success');
            }
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'not available') !== false) {
                echo "<script>alert('⚠️ Trigger prevented booking: Property is not available!');</script>";
                showAlert('Cannot book: Property is not available', 'danger');
            } else {
                showAlert('Booking failed. Please try again.', 'danger');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($property['title']); ?> - Real Estate</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .property-image {
            width: 100%;
            height: 500px;
            object-fit: cover;
            border-radius: 15px;
        }
        
        .price-tag {
            font-size: 2.5rem;
            color: #e74c3c;
            font-weight: bold;
        }
        
        .feature-badge {
            background: #3498db;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            margin: 5px;
            display: inline-block;
        }
        
        .info-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-home"></i> RealEstate</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="properties.php">Properties</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <?php displayAlert(); ?>
        
        <div class="row">
            <div class="col-md-8">
                <img src="<?php echo $property['image'] ?: 'images/101_1.jpg'; ?>" 
                     class="property-image mb-4" 
                     alt="<?php echo htmlspecialchars($property['title']); ?>">
                
                <h1><?php echo htmlspecialchars($property['title']); ?></h1>
                <p class="text-muted">
                    <i class="fas fa-map-marker-alt"></i> 
                    <?php echo htmlspecialchars($property['address'] . ', ' . $property['city'] . ', ' . $property['state']); ?>
                </p>
                
                <div class="price-tag mb-4">
                    $<?php echo number_format($property['price'], 2); ?>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="info-box text-center">
                            <i class="fas fa-bed fa-2x text-primary"></i>
                            <h4><?php echo $property['bedrooms']; ?></h4>
                            <p class="mb-0">Bedrooms</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box text-center">
                            <i class="fas fa-bath fa-2x text-primary"></i>
                            <h4><?php echo $property['bathrooms']; ?></h4>
                            <p class="mb-0">Bathrooms</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box text-center">
                            <i class="fas fa-ruler-combined fa-2x text-primary"></i>
                            <h4><?php echo $property['area']; ?></h4>
                            <p class="mb-0">Sq Ft</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box text-center">
                            <i class="fas fa-home fa-2x text-primary"></i>
                            <h4><?php echo ucfirst($property['property_type']); ?></h4>
                            <p class="mb-0">Type</p>
                        </div>
                    </div>
                </div>
                
                <h3>Description</h3>
                <p><?php echo nl2br(htmlspecialchars($property['description'])); ?></p>
                
                <?php if ($property['features']): ?>
                <h3 class="mt-4">Features</h3>
                <div>
                    <?php 
                    $features = explode(', ', $property['features']);
                    foreach ($features as $feature): 
                    ?>
                        <span class="feature-badge">
                            <i class="fas fa-check"></i> <?php echo htmlspecialchars($feature); ?>
                        </span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-check"></i> Book Viewing
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <strong>Status:</strong> 
                            <span class="badge bg-<?php echo $property['status'] === 'available' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($property['status']); ?>
                            </span>
                        </div>
                        
                        <?php if ($property['status'] === 'available'): ?>
                            <?php if (isLoggedIn()): ?>
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Name</label>
                                        <input type="text" name="name" class="form-control" 
                                               value="<?php echo htmlspecialchars($_SESSION['full_name']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Phone</label>
                                        <input type="text" name="phone" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Preferred Date</label>
                                        <input type="date" name="booking_date" class="form-control" 
                                               min="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-paper-plane"></i> Submit Booking
                                    </button>
                                </form>
                            <?php else: ?>
                                <p class="text-center">Please <a href="login.php">login</a> to book a viewing.</p>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="text-center text-muted">This property is currently not available for booking.</p>
                        <?php endif; ?>
                        
                        <div class="mt-3">
                            <p class="text-muted small">
                                <i class="fas fa-info-circle"></i> 
                                Total bookings: <?php echo $property['booking_count']; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get all features
$features = $conn->query("SELECT * FROM features ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $property_type = sanitize($_POST['property_type']);
    $status = sanitize($_POST['status']);
    $price = floatval($_POST['price']);
    $area = floatval($_POST['area']);
    $bedrooms = intval($_POST['bedrooms']);
    $bathrooms = intval($_POST['bathrooms']);
    
    // Address data
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $state = sanitize($_POST['state']);
    
    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $uploadDir = '../uploads/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $image = 'uploads/' . time() . '_' . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], '../' . $image);
    }
    
    $conn->begin_transaction();
    
    try {
        // Insert address
        $addressQuery = "INSERT INTO property_address (address, city, state) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($addressQuery);
        $stmt->bind_param("sss", $address, $city, $state);
        $stmt->execute();
        $a_id = $conn->insert_id;
        
        // Insert property
        $propertyQuery = "INSERT INTO properties (title, description, property_type, status, price, area, bedrooms, bathrooms, a_id, image) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($propertyQuery);
        $stmt->bind_param("ssssddiiis", $title, $description, $property_type, $status, $price, $area, $bedrooms, $bathrooms, $a_id, $image);
        $stmt->execute();
        $p_id = $conn->insert_id;
        
        // Insert features
        if (isset($_POST['features'])) {
            $featureQuery = "INSERT INTO property_features (p_id, f_id) VALUES (?, ?)";
            $stmt = $conn->prepare($featureQuery);
            foreach ($_POST['features'] as $f_id) {
                $f_id = intval($f_id);
                $stmt->bind_param("ii", $p_id, $f_id);
                $stmt->execute();
            }
        }
        
        $conn->commit();
        echo "<script>alert('✅ Property added successfully! All data inserted correctly.');</script>";
        showAlert('Property added successfully!', 'success');
        redirect('properties-management.php');
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = 'Failed to add property: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Property - Admin</title>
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
        
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.2);
            color: white;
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
                    <a class="nav-link" href="../logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2 class="mb-4">
                    <i class="fas fa-plus-circle"></i> Add New Property
                </h2>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Property Title *</label>
                                    <input type="text" name="title" class="form-control" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Property Type *</label>
                                    <select name="property_type" class="form-select" required>
                                        <option value="">Select Type</option>
                                        <option value="house">House</option>
                                        <option value="apartment">Apartment</option>
                                        <option value="villa">Villa</option>
                                        <option value="land">Land</option>
                                    
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="4"></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Price ($) *</label>
                                    <input type="number" name="price" class="form-control" step="0.01" required>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Area (sqft) *</label>
                                    <input type="number" name="area" class="form-control" step="0.01" required>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Bedrooms *</label>
                                    <input type="number" name="bedrooms" class="form-control" required>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Bathrooms *</label>
                                    <input type="number" name="bathrooms" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Address *</label>
                                    <input type="text" name="address" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">City *</label>
                                    <input type="text" name="city" class="form-control" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">State *</label>
                                    <input type="text" name="state" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Status *</label>
                                    <select name="status" class="form-select" required>
                                        <option value="available">Available</option>
                                        <option value="sold">Sold</option>
                                        <option value="rented">Rented</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Property Image</label>
                                    <input type="file" name="image" class="form-control" accept="image/*">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Features</label>
                                <div class="row">
                                    <?php while ($feature = $features->fetch_assoc()): ?>
                                    <div class="col-md-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" 
                                                   name="features[]" value="<?php echo $feature['f_id']; ?>"
                                                   id="feature<?php echo $feature['f_id']; ?>">
                                            <label class="form-check-label" for="feature<?php echo $feature['f_id']; ?>">
                                                <?php echo htmlspecialchars($feature['name']); ?>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="properties-management.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Add Property
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
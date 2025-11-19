<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

if (!isset($_GET['id'])) {
    die("Property ID not provided.");
}

$property_id = intval($_GET['id']);

/* -----------------------------
   FETCH PROPERTY MAIN DETAILS
------------------------------- */
$propertyQuery = $conn->prepare("SELECT * FROM properties WHERE p_id = ?");
$propertyQuery->bind_param("i", $property_id);
$propertyQuery->execute();
$property = $propertyQuery->get_result()->fetch_assoc();

if (!$property) {
    die("Property not found.");
}

/* -----------------------------
   FETCH PROPERTY ADDRESS
------------------------------- */
$addressQuery = $conn->prepare("SELECT * FROM property_address WHERE a_id = ?");
$addressQuery->bind_param("i", $property['a_id']);
$addressQuery->execute();
$address = $addressQuery->get_result()->fetch_assoc();

/* -----------------------------
   FETCH ALL FEATURES
------------------------------- */
$allFeatures = $conn->query("SELECT * FROM features ORDER BY name ASC");

/* -----------------------------
   FETCH FEATURES ASSIGNED TO THIS PROPERTY
------------------------------- */
$assignedFeatures = [];
$afQuery = $conn->prepare("SELECT f_id FROM property_features WHERE p_id = ?");
$afQuery->bind_param("i", $property_id);
$afQuery->execute();
$afResult = $afQuery->get_result();
while ($row = $afResult->fetch_assoc()) {
    $assignedFeatures[] = $row['f_id'];
}

/* -----------------------------
   UPDATE PROPERTY
------------------------------- */
if (isset($_POST['update'])) {

    $title          = $_POST['title'];
    $description    = $_POST['description'];
    $property_type  = $_POST['property_type'];
    $price          = $_POST['price'];
    $area           = $_POST['area'];
    $bedrooms       = $_POST['bedrooms'];
    $bathrooms      = $_POST['bathrooms'];
    $status         = $_POST['status'];

    $addressText = $_POST['address'];
    $city        = $_POST['city'];
    $state       = $_POST['state'];

    /* --------- IMAGE UPLOAD --------- */
    $imagePath = $property['image']; // default old image

    if (!empty($_FILES['image']['name'])) {
        $targetDir = "../uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir);

        $fileName = time() . "_" . basename($_FILES["image"]["name"]);
        $targetFilePath = $targetDir . $fileName;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFilePath)) {
            $imagePath = "uploads/" . $fileName;
        }
    }

    /* -------- UPDATE PROPERTIES -------- */
    $updatePropertyQuery = $conn->prepare("
        UPDATE properties 
        SET title=?, description=?, property_type=?, price=?, area=?, bedrooms=?, bathrooms=?, status=?, image=?
        WHERE p_id=?
    ");

    $updatePropertyQuery->bind_param(
        "sssddiissi",
        $title, $description, $property_type, $price, $area,
        $bedrooms, $bathrooms, $status, $imagePath, $property_id
    );

    /* FIX BIND_SPACE BUG */
    $updatePropertyQuery = $conn->prepare("
        UPDATE properties SET 
            title=?, description=?, property_type=?, price=?, area=?, bedrooms=?, bathrooms=?, status=?, image=?
        WHERE p_id=?
    ");
    $updatePropertyQuery->bind_param(
        "sssdiisssi",
        $title, $description, $property_type, $price, $area,
        $bedrooms, $bathrooms, $status, $imagePath, $property_id
    );

    $updatePropertyQuery->execute();

    /* -------- UPDATE ADDRESS -------- */
    $updateAddress = $conn->prepare("
        UPDATE property_address SET address=?, city=?, state=? WHERE a_id=?
    ");
    $updateAddress->bind_param("sssi", $addressText, $city, $state, $property['a_id']);
    $updateAddress->execute();

    /* -------- UPDATE FEATURES -------- */
    $conn->query("DELETE FROM property_features WHERE p_id = $property_id");

    if (!empty($_POST['features'])) {
        foreach ($_POST['features'] as $f) {
            $addF = $conn->prepare("INSERT INTO property_features (p_id, f_id) VALUES (?, ?)");
            $addF->bind_param("ii", $property_id, $f);
            $addF->execute();
        }
    }

    echo "<script>
            alert('Property updated successfully!');
            window.location.href='properties-management.php';
          </script>";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Property</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">
    <h2>Edit Property - #<?php echo $property_id; ?></h2>
    <a href="properties-management.php" class="btn btn-secondary btn-sm mb-3">Back</a>

    <form method="POST" enctype="multipart/form-data" class="card p-4 shadow">

        <h4 class="mb-3">Property Details</h4>

        <div class="row mb-3">
            <div class="col-md-6">
                <label>Title</label>
                <input type="text" name="title" class="form-control"
                       value="<?php echo htmlspecialchars($property['title']); ?>" required>
            </div>

            <div class="col-md-3">
                <label>Price</label>
                <input type="number" name="price" class="form-control"
                       value="<?php echo $property['price']; ?>" required>
            </div>

            <div class="col-md-3">
                <label>Area (sqft)</label>
                <input type="number" name="area" class="form-control"
                       value="<?php echo $property['area']; ?>" required>
            </div>
        </div>

        <label>Description</label>
        <textarea name="description" class="form-control mb-3" rows="3"><?php echo $property['description']; ?></textarea>

        <div class="row mb-3">
            <div class="col-md-4">
                <label>Property Type</label>
                <select name="property_type" class="form-control" required>
                    <?php
                    $types = ["house","apartment","villa","land","commercial"];
                    foreach ($types as $t) {
                        $sel = ($property['property_type'] == $t) ? "selected" : "";
                        echo "<option $sel>$t</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="col-md-4">
                <label>Bedrooms</label>
                <input type="number" name="bedrooms" class="form-control"
                       value="<?php echo $property['bedrooms']; ?>">
            </div>

            <div class="col-md-4">
                <label>Bathrooms</label>
                <input type="number" name="bathrooms" class="form-control"
                       value="<?php echo $property['bathrooms']; ?>">
            </div>
        </div>

        <div class="mb-3">
            <label>Status</label>
            <select name="status" class="form-control">
                <option <?php echo ($property['status']=="available"?"selected":""); ?>>available</option>
                <option <?php echo ($property['status']=="sold"?"selected":""); ?>>sold</option>
                <option <?php echo ($property['status']=="rented"?"selected":""); ?>>rented</option>
            </select>
        </div>

        <hr>
        <h4 class="mt-4">Address Details</h4>

        <div class="mb-3">
            <label>Address</label>
            <input type="text" name="address" class="form-control"
                   value="<?php echo htmlspecialchars($address['address']); ?>" required>
        </div>

        <div class="row mb-3">
            <div class="col-md-6">
                <label>City</label>
                <input type="text" name="city" class="form-control"
                       value="<?php echo $address['city']; ?>" required>
            </div>
            <div class="col-md-6">
                <label>State</label>
                <input type="text" name="state" class="form-control"
                       value="<?php echo $address['state']; ?>" required>
            </div>
        </div>

        <hr>
        <h4 class="mt-4">Features</h4>

        <div class="row">
            <?php while ($f = $allFeatures->fetch_assoc()): ?>
                <div class="col-md-4">
                    <label>
                        <input type="checkbox" name="features[]" value="<?php echo $f['f_id']; ?>"
                            <?php echo (in_array($f['f_id'], $assignedFeatures)) ? "checked" : ""; ?>>
                        <?php echo $f['name']; ?>
                    </label>
                </div>
            <?php endwhile; ?>
        </div>

        <hr>
        <h4 class="mt-4">Property Image</h4>
        <img src="../<?php echo $property['image']; ?>" width="200" class="mb-2 border">
        <input type="file" name="image" class="form-control">

        <br>
        <button type="submit" name="update" class="btn btn-primary">Update Property</button>
    </form>
</div>

</body>
</html>

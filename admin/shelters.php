<?php
include '../user/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** @var mysqli|false $conn */

// Admin access security check
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header("Location: ../user/login.php");
    exit();
}

$message = '';
$status_type = '';

// Auto-create evacuation_shelters table if needed
if (isset($conn) && $conn instanceof mysqli) {
    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS evacuation_shelters (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        barangay VARCHAR(100) NOT NULL,
        capacity INT NOT NULL DEFAULT 0,
        contact_number VARCHAR(50) NULL,
        latitude DECIMAL(10, 8) NOT NULL,
        longitude DECIMAL(11, 8) NOT NULL,
        risk_level VARCHAR(20) NOT NULL DEFAULT 'Safe',
        status VARCHAR(50) NOT NULL DEFAULT 'Open',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

// Handle Add Location / Hazard Area
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_location'])) {
    $name = trim($_POST['name']);
    $barangay = trim($_POST['barangay']);
    $capacity = intval($_POST['capacity'] ?? 0);
    $contact = trim($_POST['contact_number'] ?? 'N/A');
    $lat = floatval($_POST['latitude']);
    $lng = floatval($_POST['longitude']);
    $risk_level = $_POST['risk_level'] ?? 'Safe';
    $status = trim($_POST['status'] ?? 'Open');

    if (isset($conn) && $conn instanceof mysqli && !empty($name) && !empty($barangay) && $lat != 0 && $lng != 0) {
        $stmt = mysqli_prepare($conn, "INSERT INTO evacuation_shelters (name, barangay, capacity, contact_number, latitude, longitude, risk_level, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssisddss", $name, $barangay, $capacity, $contact, $lat, $lng, $risk_level, $status);
            if (mysqli_stmt_execute($stmt)) {
                $message = "Map location successfully added!";
                $status_type = "success";
            } else {
                $message = "Error adding location: " . mysqli_error($conn);
                $status_type = "error";
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $message = "Please fill in all required fields and valid coordinates.";
        $status_type = "error";
    }
}

// Handle Delete Location
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_location'])) {
    $loc_id = intval($_POST['location_id']);
    if (isset($conn) && $conn instanceof mysqli && $loc_id > 0) {
        $stmt_del = mysqli_prepare($conn, "DELETE FROM evacuation_shelters WHERE id = ?");
        if ($stmt_del) {
            mysqli_stmt_bind_param($stmt_del, "i", $loc_id);
            if (mysqli_stmt_execute($stmt_del)) {
                $message = "Location deleted successfully.";
                $status_type = "success";
            }
            mysqli_stmt_close($stmt_del);
        }
    }
}

// Fetch Existing Locations
$locations = [];
if (isset($conn) && $conn instanceof mysqli) {
    $res = @mysqli_query($conn, "SELECT * FROM evacuation_shelters ORDER BY created_at DESC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $locations[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shelters & Risk Areas - HK Admin</title>
    <link rel="stylesheet" href="cssadmin/admin.css">
    <link rel="stylesheet" href="cssadmin/sidebar.css">
    <link rel="stylesheet" href="cssadmin/accounts.css">
</head>
<body>

    <div class="admin-wrapper">
        <?php include 'sidebar.php'; ?>

        <main class="admin-content">
            <header class="content-header">
                <h1>Shelter & Risk Zone Control</h1>
                <p class="subtitle">Add exact coordinates for evacuation centers and hazard zones</p>
            </header>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $status_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="workspace-grid">
                
                <!-- ADD FORM -->
                <section class="workspace-card">
                    <h2>Add Map Location / Area</h2>
                    <form action="shelters.php" method="POST" class="advisory-form">
                        
                        <div class="form-group">
                            <label>Location / Area Name</label>
                            <input type="text" name="name" class="form-input" placeholder="e.g. Brgy. Gym or Riverbank Lowland" required>
                        </div>

                        <div class="form-group">
                            <label>Barangay</label>
                            <select name="barangay" class="form-input" required>
                                <option value="Bombongan">Brgy. Bombongan</option>
                                <option value="Can-Cal-Lan">Brgy. Can-Cal-Lan</option>
                                <option value="Lagundi">Brgy. Lagundi</option>
                                <option value="Maybancal">Brgy. Maybancal</option>
                                <option value="San Guillermo">Brgy. San Guillermo</option>
                                <option value="San Jose">Brgy. San Jose</option>
                                <option value="San Juan">Brgy. San Juan</option>
                                <option value="San Pedro">Brgy. San Pedro</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Type / Risk Level</label>
                            <select name="risk_level" class="form-input" required>
                                <option value="Safe">Safe (Green Evacuation Shelter)</option>
                                <option value="Moderate">Moderate (Yellow Risk Warning)</option>
                                <option value="High">High (Red Severe Hazard Zone)</option>
                            </select>
                        </div>

                        <div style="display:flex; gap:10px;">
                            <div class="form-group" style="flex:1;">
                                <label>Latitude (e.g. 14.5126)</label>
                                <input type="number" step="any" name="latitude" class="form-input" placeholder="14.5126" required>
                            </div>
                            <div class="form-group" style="flex:1;">
                                <label>Longitude (e.g. 121.2372)</label>
                                <input type="number" step="any" name="longitude" class="form-input" placeholder="121.2372" required>
                            </div>
                        </div>

                        <div style="display:flex; gap:10px;">
                            <div class="form-group" style="flex:1;">
                                <label>Capacity (Persons)</label>
                                <input type="number" name="capacity" class="form-input" value="100">
                            </div>
                            <div class="form-group" style="flex:1;">
                                <label>Contact Number</label>
                                <input type="text" name="contact_number" class="form-input" placeholder="(02) 8653-xxxx">
                            </div>
                        </div>

                        <button type="submit" name="add_location" class="btn-publish">Add to Map</button>
                    </form>
                </section>

                <!-- LOCATIONS LIST -->
                <section class="workspace-card">
                    <h2>Active Map Markers (<?php echo count($locations); ?>)</h2>
                    <div class="table-container">
                        <table class="accounts-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Barangay</th>
                                    <th>Risk</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($locations)): ?>
                                    <?php foreach ($locations as $loc): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($loc['name']); ?></strong></td>
                                            <td>📍 <?php echo htmlspecialchars($loc['barangay']); ?></td>
                                            <td>
                                                <span class="role-badge" style="background-color:<?php echo $loc['risk_level'] === 'High' ? '#fee2e2' : ($loc['risk_level'] === 'Moderate' ? '#fef08a' : '#d1fae5'); ?>; color:#000;">
                                                    <?php echo $loc['risk_level']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form action="shelters.php" method="POST" onsubmit="return confirm('Remove this location from the map?');">
                                                    <input type="hidden" name="location_id" value="<?php echo $loc['id']; ?>">
                                                    <button type="submit" name="delete_location" class="btn-action-delete">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="empty-table">No custom locations added yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            </div>
        </main>
    </div>

</body>
</html>
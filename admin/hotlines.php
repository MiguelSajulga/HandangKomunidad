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

// Auto-create emergency_hotlines table if needed
if (isset($conn) && $conn instanceof mysqli) {
    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS emergency_hotlines (
        id INT AUTO_INCREMENT PRIMARY KEY,
        department VARCHAR(255) NOT NULL,
        barangay VARCHAR(100) NOT NULL DEFAULT 'Morong Wide',
        contact_number VARCHAR(100) NOT NULL,
        description TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

// Handle Add / Edit Hotline Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_hotline'])) {
    $hotline_id = intval($_POST['hotline_id'] ?? 0);
    $department = trim($_POST['department']);
    $barangay = trim($_POST['barangay']);
    $contact_number = trim($_POST['contact_number']);
    $description = trim($_POST['description']);

    if (isset($conn) && $conn instanceof mysqli && !empty($department) && !empty($contact_number)) {
        if ($hotline_id > 0) {
            // Update Existing Hotline
            $stmt = mysqli_prepare($conn, "UPDATE emergency_hotlines SET department = ?, barangay = ?, contact_number = ?, description = ? WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssssi", $department, $barangay, $contact_number, $description, $hotline_id);
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Hotline updated successfully!";
                    $status_type = "success";
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            // Insert New Hotline
            $stmt = mysqli_prepare($conn, "INSERT INTO emergency_hotlines (department, barangay, contact_number, description) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssss", $department, $barangay, $contact_number, $description);
                if (mysqli_stmt_execute($stmt)) {
                    $message = "New emergency hotline added successfully!";
                    $status_type = "success";
                }
                mysqli_stmt_close($stmt);
            }
        }
    } else {
        $message = "Please fill in all required fields (Department Name and Contact Number).";
        $status_type = "error";
    }
}

// Handle Delete Hotline
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_hotline'])) {
    $target_id = intval($_POST['hotline_id']);
    if (isset($conn) && $conn instanceof mysqli && $target_id > 0) {
        $stmt_del = mysqli_prepare($conn, "DELETE FROM emergency_hotlines WHERE id = ?");
        if ($stmt_del) {
            mysqli_stmt_bind_param($stmt_del, "i", $target_id);
            if (mysqli_stmt_execute($stmt_del)) {
                $message = "Emergency hotline deleted successfully.";
                $status_type = "success";
            }
            mysqli_stmt_close($stmt_del);
        }
    }
}

// Search and Filter logic
$search = trim($_GET['search'] ?? '');
$filter_barangay = trim($_GET['barangay'] ?? 'All');

$query = "SELECT * FROM emergency_hotlines WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (department LIKE ? OR description LIKE ? OR contact_number LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if ($filter_barangay !== 'All' && !empty($filter_barangay)) {
    $query .= " AND barangay = ?";
    $params[] = $filter_barangay;
    $types .= "s";
}

$query .= " ORDER BY created_at DESC";

$hotlines = [];
if (isset($conn) && $conn instanceof mysqli) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $stmt_fetch = mysqli_prepare($conn, $query);
    if ($stmt_fetch && !empty($params)) {
        mysqli_stmt_bind_param($stmt_fetch, $types, ...$params);
    }
    if ($stmt_fetch) {
        mysqli_stmt_execute($stmt_fetch);
        $res = mysqli_stmt_get_result($stmt_fetch);
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $hotlines[] = $row;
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
    <title>Emergency Hotlines Control - HK Admin</title>
    <link rel="stylesheet" href="cssadmin/admin.css">
    <link rel="stylesheet" href="cssadmin/sidebar.css">
    <link rel="stylesheet" href="cssadmin/accounts.css">
    <link rel="stylesheet" href="cssadmin/hotlines.css">
</head>
<body>

    <div class="admin-wrapper">
        <?php include 'sidebar.php'; ?>

        <main class="admin-content">
            <header class="content-header">
                <h1>Emergency Hotlines Directory Control</h1>
                <p class="subtitle">Add, update, or remove municipal and barangay emergency contacts</p>
            </header>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $status_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="workspace-grid">
                
                <!-- ADD / EDIT FORM -->
                <section class="workspace-card">
                    <h2 id="formTitle">Add Emergency Hotline</h2>
                    <form action="hotlines.php" method="POST" class="advisory-form" id="hotlineForm">
                        <input type="hidden" name="hotline_id" id="hotlineId" value="0">
                        
                        <div class="form-group">
                            <label>Department / Agency Name</label>
                            <input type="text" name="department" id="departmentInput" class="form-input" placeholder="e.g. MDRRMO Main or Morong Police" required>
                        </div>

                        <div class="form-group">
                            <label>Assigned Barangay / Scope</label>
                            <select name="barangay" id="barangaySelect" class="form-input" required>
                                <option value="Morong Wide">All Barangays (Morong Wide)</option>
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
                            <label>Contact Number(s)</label>
                            <input type="text" name="contact_number" id="contactInput" class="form-input" placeholder="e.g. (02) 8653-0000 / 0917-123-4567" required>
                        </div>

                        <div class="form-group">
                            <label>Description / Operating Hours</label>
                            <textarea name="description" id="descriptionInput" rows="3" class="form-input" placeholder="e.g. 24/7 Emergency Dispatch and Trauma Services"></textarea>
                        </div>

                        <div class="form-actions-row">
                            <button type="button" class="btn-cancel-edit hidden" id="cancelEditBtn" onclick="resetForm()">Cancel</button>
                            <button type="submit" name="save_hotline" class="btn-publish" id="submitBtn">Save Hotline</button>
                        </div>
                    </form>
                </section>

                <!-- HOTLINES DIRECTORY TABLE -->
                <section class="workspace-card">
                    <h2>Active Emergency Directory (<?php echo count($hotlines); ?>)</h2>
                    <div class="table-container">
                        <table class="accounts-table">
                            <thead>
                                <tr>
                                    <th>Department</th>
                                    <th>Scope</th>
                                    <th>Contact</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($hotlines)): ?>
                                    <?php foreach ($hotlines as $h): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($h['department']); ?></strong>
                                                <p style="margin:2px 0 0 0; font-size:0.8rem; color:#64748b;"><?php echo htmlspecialchars($h['description']); ?></p>
                                            </td>
                                            <td><span class="location-badge">📍 <?php echo htmlspecialchars($h['barangay']); ?></span></td>
                                            <td>☎️ <strong><?php echo htmlspecialchars($h['contact_number']); ?></strong></td>
                                            <td class="action-cells">
                                                <button type="button" class="btn-action-role" onclick="editHotline(<?php echo htmlspecialchars(json_encode($h), ENT_QUOTES); ?>)">Edit</button>
                                                <form action="hotlines.php" method="POST" onsubmit="return confirm('Delete this hotline record?');">
                                                    <input type="hidden" name="hotline_id" value="<?php echo $h['id']; ?>">
                                                    <button type="submit" name="delete_hotline" class="btn-action-delete">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="empty-table">No emergency hotlines found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            </div>
        </main>
    </div>

    <script>
        function editHotline(item) {
            document.getElementById('formTitle').innerText = 'Edit Hotline Record';
            document.getElementById('hotlineId').value = item.id;
            document.getElementById('departmentInput').value = item.department;
            document.getElementById('barangaySelect').value = item.barangay;
            document.getElementById('contactInput').value = item.contact_number;
            document.getElementById('descriptionInput').value = item.description || '';
            document.getElementById('submitBtn').innerText = 'Update Hotline';
            document.getElementById('cancelEditBtn').classList.remove('hidden');
        }

        function resetForm() {
            document.getElementById('formTitle').innerText = 'Add Emergency Hotline';
            document.getElementById('hotlineId').value = 0;
            document.getElementById('hotlineForm').reset();
            document.getElementById('submitBtn').innerText = 'Save Hotline';
            document.getElementById('cancelEditBtn').classList.add('hidden');
        }
    </script>

</body>
</html>
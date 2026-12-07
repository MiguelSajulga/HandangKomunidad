<?php
// Include database connection from user directory
include '../user/db.php';
session_start();

$message = '';$status_type = '';

// Handle Bulk Advisory Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected_advisories'])) {
    if (isset($conn) &&$conn && !empty($_POST['selected_ids']) && is_array($_POST['selected_ids'])) {
        $selected_ids = array_map('intval',$_POST['selected_ids']);
        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
        $types = str_repeat('i', count($selected_ids));

        $stmt_bulk = mysqli_prepare($conn, "DELETE FROM advisories WHERE id IN ($placeholders)");
        if ($stmt_bulk) {
            mysqli_stmt_bind_param($stmt_bulk, $types, ...$selected_ids);
            if (mysqli_stmt_execute($stmt_bulk)) {$deleted_count = mysqli_stmt_affected_rows($stmt_bulk);$message = "Successfully deleted $deleted_count advisory(ies)!";
                $status_type = "success";
            } else {
                $message = "Error deleting selected advisories: " . mysqli_error($conn);$status_type = "error";
            }
            mysqli_stmt_close($stmt_bulk);
        }
    } else {
        $message = "Please select at least one advisory to delete.";
        $status_type = "error";
    }
}

// Handle Advisory / News Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publish_advisory'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $severity =$_POST['severity'] ?? 'Notice';
    $barangay = trim($_POST['barangay'] ?? 'All Barangays');

    if (!isset($conn) || !$conn) {$message = "Database connection error. Please verify your MySQL server status.";
        $status_type = "error";
    } elseif (!empty($title) && !empty($content)) {
        // Automatically create table if it doesn't exist yet
        $create_table = "CREATE TABLE IF NOT EXISTS advisories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            municipality VARCHAR(100) NOT NULL DEFAULT 'All Barangays',
            severity VARCHAR(50) NOT NULL,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            attachment LONGBLOB NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        @mysqli_query($conn,$create_table);

        // Check and read uploaded file
        $has_image = isset($_FILES['attachment']) &&$_FILES['attachment']['error'] === UPLOAD_ERR_OK;

        // Insert Advisory into Database safely using prepared statements
        $stmt = mysqli_prepare($conn, "INSERT INTO advisories (municipality, severity, title, content, attachment) VALUES (?, ?, ?, ?, ?)");
        
        if ($stmt) {$null = NULL;
            mysqli_stmt_bind_param($stmt, "ssssb", $barangay, $severity,$title, $content,$null);

            if ($has_image) {
                $binaryContent = file_get_contents($_FILES['attachment']['tmp_name']);
                if ($binaryContent !== false) {
                    mysqli_stmt_send_long_data($stmt, 4,$binaryContent);
                }
            }

            if (mysqli_stmt_execute($stmt)) {$message = "Advisory published successfully!";
                $status_type = "success";
            } else {
                $message = "Error publishing advisory: " . mysqli_error($conn);$status_type = "error";
            }
            mysqli_stmt_close($stmt);
        } else {
            $message = "Database query preparation failed: " . mysqli_error($conn);$status_type = "error";
        }
    } else {
        $message = "Please enter both title and content.";
        $status_type = "error";
    }
}

// Fetch all existing posted advisories
$posted_advisories = [];
if (isset($conn) &&$conn) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $fetch_query = "SELECT id, municipality, severity, title, content, created_at FROM advisories ORDER BY created_at DESC";
    $fetch_res = @mysqli_query($conn,$fetch_query);
    if ($fetch_res) {
        while ($row = mysqli_fetch_assoc($fetch_res)) {
            $posted_advisories[] =$row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HandangKomunidad - Admin Dashboard</title>
    <link rel="stylesheet" href="cssadmin/admin.css">
</head>
<body>

    <div class="admin-wrapper">
        <!-- Include Admin Sidebar -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Workspace -->
        <main class="admin-content">
            <header class="content-header">
                <h1>Dashboard</h1>
                <p class="subtitle">Publish official advisories and news updates for Morong residents</p>
            </header>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $status_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- TWO-COLUMN WORKSPACE GRID -->
            <div class="workspace-grid">
                
                <!-- LEFT COLUMN: FORM -->
                <section class="workspace-card">
                    <h2>Advisories / Updates</h2>

                    <form action="admin.php" method="POST" enctype="multipart/form-data" class="advisory-form">
                        
                        <div class="form-group">
                            <label for="severity">Severity Level</label>
                            <select name="severity" id="severity" class="form-input">
                                <option value="Notice">Notice (Green)</option>
                                <option value="Warning">Warning (Yellow)</option>
                                <option value="Urgent">Urgent (Red)</option>
                            </select>
                        </div>

                        <!-- MORONG BARANGAY SELECTION DROPDOWN -->
                        <div class="form-group">
                            <label for="barangay">Target Location / Barangay</label>
                            <select name="barangay" id="barangay" class="form-input" required>
                                <option value="All Barangays">All Barangays (Morong Wide)</option>
                                <option value="Bombongan">Brgy. Bombongan</option>
                                <option value="Can-Cal-Lan">Brgy. Can-Cal-Lan (Caniogan-Calero-Lanang)</option>
                                <option value="Lagundi">Brgy. Lagundi</option>
                                <option value="Maybancal">Brgy. Maybancal</option>
                                <option value="San Guillermo">Brgy. San Guillermo</option>
                                <option value="San Jose">Brgy. San Jose</option>
                                <option value="San Juan">Brgy. San Juan</option>
                                <option value="San Pedro">Brgy. San Pedro (Poblacion)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="title">Title</label>
                            <input type="text" name="title" id="title" class="form-input" placeholder="Enter advisory/news title..." required>
                        </div>

                        <div class="form-group">
                            <label for="content">Text Box</label>
                            <textarea name="content" id="content" rows="6" class="form-input" placeholder="Write official advisory body text..." required></textarea>
                        </div>

                        <div class="form-group">
                            <label for="attachment">Add File / Attachment</label>
                            <input type="file" name="attachment" id="attachment" class="file-input" accept="image/*">
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="publish_advisory" class="btn-publish">Publish</button>
                        </div>

                    </form>
                </section>

                <!-- RIGHT COLUMN: POSTED ADVISORIES LIST WITH MULTI-SELECT -->
                <section class="workspace-card list-card">
                    <h2>Manage Posted News</h2>

                    <?php if (!empty($posted_advisories)): ?>
                        <form action="admin.php" method="POST" id="bulkDeleteForm">
                            <input type="hidden" name="delete_selected_advisories" value="1">
                            
                            <!-- BULK ACTION TOOLBAR -->
                            <div class="bulk-toolbar">
                                <label class="select-all-label">
                                    <input type="checkbox" id="selectAllCheckbox" onclick="toggleSelectAll(this)"> Select All
                                </label>
                                <button type="button" class="btn-delete-bulk" onclick="openDeleteModal()">
                                    🗑️ Delete Selected
                                </button>
                            </div>

                            <div class="advisories-list">
                                <?php foreach ($posted_advisories as $adv):$badge_class = 'badge-notice';
                                    if ($adv['severity'] === 'Urgent')$badge_class = 'badge-urgent';
                                    if ($adv['severity'] === 'Warning')$badge_class = 'badge-warning';
                                ?>
                                    <div class="posted-item">
                                        <div class="item-header">
                                            <div class="item-header-left">
                                                <input type="checkbox" name="selected_ids[]" value="<?php echo $adv['id']; ?>" class="item-checkbox">
                                                <span class="badge <?php echo $badge_class; ?>">
                                                    <?php echo htmlspecialchars($adv['severity']); ?>
                                                </span>
                                            </div>
                                            <span class="item-date">
                                                📍 <?php echo htmlspecialchars($adv['municipality']); ?>
                                            </span>
                                        </div>

                                        <h3 class="item-title"><?php echo htmlspecialchars($adv['title']); ?></h3>
                                        <p class="item-snippet"><?php echo htmlspecialchars(mb_strimwidth($adv['content'], 0, 100, "...")); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                        </form>
                    <?php else: ?>
                        <div class="empty-list">
                            <p>No published advisories yet.</p>
                        </div>
                    <?php endif; ?>
                </section>

            </div>
        </main>
    </div>

    <!-- IN-APP CONFIRMATION MODAL -->
    <div id="deleteModal" class="modal-overlay hidden">
        <div class="modal-card">
            <div class="modal-header">
                <h3>Confirm Deletion</h3>
            </div>
            <div class="modal-body">
                <p id="modalMessage">Are you sure you want to delete the selected advisories?</p>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-modal-cancel" onclick="closeDeleteModal()">Cancel</button>
                <button type="button" class="btn-modal-confirm" onclick="confirmDelete()">Yes, Delete</button>
            </div>
        </div>
    </div>

    <script>
        function toggleSelectAll(master) {
            const checkboxes = document.querySelectorAll('.item-checkbox');
            checkboxes.forEach(cb => cb.checked = master.checked);
        }

        function openDeleteModal() {
            const checkedBoxes = document.querySelectorAll('.item-checkbox:checked');
            if (checkedBoxes.length === 0) {
                alert('Please select at least one advisory to delete.');
                return;
            }
            document.getElementById('modalMessage').innerText = `Are you sure you want to delete ${checkedBoxes.length} selected advisory(ies)?`;
            document.getElementById('deleteModal').classList.remove('hidden');
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }

        function confirmDelete() {
            document.getElementById('bulkDeleteForm').submit();
        }
    </script>

</body>
</html>
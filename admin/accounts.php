<?php
include '../user/db.php';
session_start();

// Admin access security check
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header("Location: ../user/login.php");
    exit();
}

$message = '';$status_type = '';

// Handle Role Updates (Promote / Demote)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $target_user_id = intval($_POST['user_id']);
    $new_role =$_POST['role'] === 'Admin' ? 'Admin' : 'Resident';

    // Prevent self-demotion
    if ($target_user_id === intval($_SESSION['user_id']) && $new_role !== 'Admin') {$message = "You cannot demote your own active admin account.";
        $status_type = "error";
    } else {
        if (isset($conn) &&$conn) {
            $stmt_role = mysqli_prepare($conn, "UPDATE users SET role = ? WHERE id = ?");
            if ($stmt_role) {
                mysqli_stmt_bind_param($stmt_role, "si", $new_role,$target_user_id);
                if (mysqli_stmt_execute($stmt_role)) {$message = "User role updated successfully!";
                    $status_type = "success";
                } else {
                    $message = "Error updating role: " . mysqli_error($conn);$status_type = "error";
                }
                mysqli_stmt_close($stmt_role);
            }
        }
    }
}

// Handle Account Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $target_user_id = intval($_POST['user_id']);

    // Prevent self-deletion
    if ($target_user_id === intval($_SESSION['user_id'])) {$message = "You cannot delete your own active admin account.";
        $status_type = "error";
    } else {
        if (isset($conn) &&$conn) {
            $stmt_del = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
            if ($stmt_del) {
                mysqli_stmt_bind_param($stmt_del, "i", $target_user_id);
                if (mysqli_stmt_execute($stmt_del)) {$message = "User account deleted successfully.";
                    $status_type = "success";
                } else {
                    $message = "Error deleting user: " . mysqli_error($conn);$status_type = "error";
                }
                mysqli_stmt_close($stmt_del);
            }
        }
    }
}

// Filter and Search Logic
$search = trim($_GET['search'] ?? '');
$filter_barangay = trim($_GET['barangay'] ?? 'All');

$query = "SELECT id, username, email, barangay, role, created_at FROM users WHERE 1=1";
$params = [];$types = "";

if (!empty($search)) {$query .= " AND (username LIKE ? OR email LIKE ?)";
    $search_param = "\%" . $search . "%";
    $params[] =$search_param;
    $params[] =$search_param;
    $types .= "ss";
}

if ($filter_barangay !== 'All' && !empty($filter_barangay)) {$query .= " AND barangay = ?";
    $params[] =$filter_barangay;
    $types .= "s";
}

$query .= " ORDER BY created_at DESC";

$result = false;
if (isset($conn) && $conn) {$stmt_fetch = mysqli_prepare($conn,$query);
    if ($stmt_fetch && !empty($params)) {
        mysqli_stmt_bind_param($stmt_fetch, $types, ...$params);
    }
    if ($stmt_fetch) {
        mysqli_stmt_execute($stmt_fetch);
        $result = mysqli_stmt_get_result($stmt_fetch);
    } else {
        $result = mysqli_query($conn, "SELECT id, username, email, barangay, role, created_at FROM users ORDER BY created_at DESC");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Management - HandangKomunidad</title>
    <link rel="stylesheet" href="cssadmin/admin.css">
    <link rel="stylesheet" href="cssadmin/sidebar.css">
    <link rel="stylesheet" href="cssadmin/accounts.css">
</head>
<body>

    <div class="admin-wrapper">
        <!-- Include Admin Sidebar -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Workspace -->
        <main class="admin-content">
            <header class="content-header">
                <h1>Registered User Accounts</h1>
                <p class="subtitle">Manage user permissions, barangay assignments, and registered residents</p>
            </header>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $status_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- FILTER & SEARCH TOOLBAR -->
            <section class="toolbar-card">
                <form action="accounts.php" method="GET" class="filter-form">
                    <div class="filter-group">
                        <input type="text" name="search" class="form-input" placeholder="Search username or email..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>

                    <div class="filter-group">
                        <select name="barangay" class="form-input" onchange="this.form.submit()">
                            <option value="All" <?php echo $filter_barangay === 'All' ? 'selected' : ''; ?>>All Barangays</option>
                            <option value="Bombongan" <?php echo $filter_barangay === 'Bombongan' ? 'selected' : ''; ?>>Brgy. Bombongan</option>
                            <option value="Can-Cal-Lan" <?php echo $filter_barangay === 'Can-Cal-Lan' ? 'selected' : ''; ?>>Brgy. Can-Cal-Lan</option>
                            <option value="Lagundi" <?php echo $filter_barangay === 'Lagundi' ? 'selected' : ''; ?>>Brgy. Lagundi</option>
                            <option value="Maybancal" <?php echo $filter_barangay === 'Maybancal' ? 'selected' : ''; ?>>Brgy. Maybancal</option>
                            <option value="San Guillermo" <?php echo $filter_barangay === 'San Guillermo' ? 'selected' : ''; ?>>Brgy. San Guillermo</option>
                            <option value="San Jose" <?php echo $filter_barangay === 'San Jose' ? 'selected' : ''; ?>>Brgy. San Jose</option>
                            <option value="San Juan" <?php echo $filter_barangay === 'San Juan' ? 'selected' : ''; ?>>Brgy. San Juan</option>
                            <option value="San Pedro" <?php echo $filter_barangay === 'San Pedro' ? 'selected' : ''; ?>>Brgy. San Pedro</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-filter">Filter</button>
                    <a href="accounts.php" class="btn-reset">Reset</a>
                </form>
            </section>

            <!-- ACCOUNTS DATA TABLE -->
            <section class="workspace-card full-width">
                <div class="table-container">
                    <table class="accounts-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Barangay</th>
                                <th>Role</th>
                                <th>Registered On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                <?php while ($user = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td>#<?php echo $user['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><span class="location-badge">📍 <?php echo htmlspecialchars($user['barangay']); ?></span></td>
                                        <td>
                                            <span class="role-badge <?php echo $user['role'] === 'Admin' ? 'role-admin' : 'role-resident'; ?>">
                                                <?php echo htmlspecialchars($user['role']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y - h:i A', strtotime($user['created_at'])); ?></td>
                                        <td class="action-cells">
                                            <!-- Role Toggle Form -->
                                            <form action="accounts.php" method="POST" class="inline-form">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="role" value="<?php echo $user['role'] === 'Admin' ? 'Resident' : 'Admin'; ?>">
                                                <button type="submit" name="update_role" class="btn-action-role">
                                                    <?php echo $user['role'] === 'Admin' ? 'Demote to Resident' : 'Promote to Admin'; ?>
                                                </button>
                                            </form>

                                            <!-- Delete Trigger -->
                                            <?php if (intval($user['id']) !== intval($_SESSION['user_id'])): ?>
                                                <button type="button" class="btn-action-delete" onclick="openDeleteUserModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username'], ENT_QUOTES); ?>')">
                                                    Delete
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="empty-table">No user accounts found matching your query.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <!-- IN-APP ACCOUNT DELETION MODAL -->
    <div id="deleteUserModal" class="modal-overlay hidden">
        <div class="modal-card">
            <div class="modal-header">
                <h3>Confirm User Deletion</h3>
            </div>
            <div class="modal-body">
                <p id="deleteModalText">Are you sure you want to delete this user account?</p>
            </div>
            <form action="accounts.php" method="POST" id="deleteUserForm">
                <input type="hidden" name="user_id" id="modalUserId">
                <div class="modal-actions">
                    <button type="button" class="btn-modal-cancel" onclick="closeDeleteUserModal()">Cancel</button>
                    <button type="submit" name="delete_user" class="btn-modal-confirm">Delete Account</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openDeleteUserModal(userId, username) {
            document.getElementById('modalUserId').value = userId;
            document.getElementById('deleteModalText').innerText = `Are you sure you want to permanently delete the account for "${username}"?`;
            document.getElementById('deleteUserModal').classList.remove('hidden');
        }

        function closeDeleteUserModal() {
            document.getElementById('deleteUserModal').classList.add('hidden');
        }
    </script>

</body>
</html>
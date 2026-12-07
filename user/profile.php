<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$status_type = '';

// Handle Profile Details Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $barangay = trim($_POST['barangay']);

    if (!isset($conn) || !$conn) {
        $message = "Database connection error. Please check your XAMPP MySQL server.";
        $status_type = "error";
    } elseif (!empty($username) && !empty($email) && !empty($barangay)) {
        $stmt_upd = mysqli_prepare($conn, "UPDATE users SET username = ?, email = ?, barangay = ? WHERE id = ?");
        if ($stmt_upd) {
            mysqli_stmt_bind_param($stmt_upd, "sssi", $username, $email, $barangay, $user_id);
            if (mysqli_stmt_execute($stmt_upd)) {
                $_SESSION['username'] = $username;
                $_SESSION['barangay'] = $barangay;
                $message = "Profile details updated successfully!";
                $status_type = "success";
            } else {
                $message = "Error updating profile: " . mysqli_error($conn);
                $status_type = "error";
            }
            mysqli_stmt_close($stmt_upd);
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];

    if (!isset($conn) || !$conn) {
        $message = "Database connection error. Please check your XAMPP MySQL server.";
        $status_type = "error";
    } elseif (!empty($current_password) && !empty($new_password)) {
        $stmt_pass = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ?");
        if ($stmt_pass) {
            mysqli_stmt_bind_param($stmt_pass, "i", $user_id);
            mysqli_stmt_execute($stmt_pass);
            $res_pass = mysqli_stmt_get_result($stmt_pass);
            if ($res_pass && $user = mysqli_fetch_assoc($res_pass)) {
                if (password_verify($current_password, $user['password'])) {
                    $new_hashed = password_hash($new_password, PASSWORD_BCRYPT);
                    $stmt_upd_pass = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
                    if ($stmt_upd_pass) {
                        mysqli_stmt_bind_param($stmt_upd_pass, "si", $new_hashed, $user_id);
                        if (mysqli_stmt_execute($stmt_upd_pass)) {
                            $message = "Password updated successfully!";
                            $status_type = "success";
                        }
                        mysqli_stmt_close($stmt_upd_pass);
                    }
                } else {
                    $message = "Incorrect current password.";
                    $status_type = "error";
                }
            }
            mysqli_stmt_close($stmt_pass);
        }
    }
}

// Handle Post Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_post'])) {
    $thread_id = intval($_POST['thread_id']);
    if (isset($conn) && $conn) {
        $stmt_del = mysqli_prepare($conn, "DELETE FROM forum_threads WHERE id = ? AND user_id = ?");
        if ($stmt_del) {
            mysqli_stmt_bind_param($stmt_del, "ii", $thread_id, $user_id);
            if (mysqli_stmt_execute($stmt_del)) {
                $message = "Topic deleted successfully.";
                $status_type = "success";
            } else {
                $message = "Error deleting topic: " . mysqli_error($conn);
                $status_type = "error";
            }
            mysqli_stmt_close($stmt_del);
        }
    }
}

// Fetch Current User Details
$user_info = null;
if (isset($conn) && $conn) {
    $stmt_user = mysqli_prepare($conn, "SELECT username, email, barangay, created_at FROM users WHERE id = ?");
    if ($stmt_user) {
        mysqli_stmt_bind_param($stmt_user, "i", $user_id);
        mysqli_stmt_execute($stmt_user);
        $res_user = mysqli_stmt_get_result($stmt_user);
        if ($res_user) {
            $user_info = mysqli_fetch_assoc($res_user);
        }
        mysqli_stmt_close($stmt_user);
    }
}

// Fetch User's Created Forum Topics
$my_posts = [];
if (isset($conn) && $conn) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $stmt_posts = mysqli_prepare($conn, "SELECT id, title, barangay, created_at FROM forum_threads WHERE user_id = ? ORDER BY created_at DESC");
    if ($stmt_posts) {
        mysqli_stmt_bind_param($stmt_posts, "i", $user_id);
        mysqli_stmt_execute($stmt_posts);
        $res_posts = mysqli_stmt_get_result($stmt_posts);
        if ($res_posts) {
            while ($row = mysqli_fetch_assoc($res_posts)) {
                $my_posts[] = $row;
            }
        }
        mysqli_stmt_close($stmt_posts);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - HandangKomunidad</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/profile.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="profile-wrapper">
        <header class="profile-header">
            <h1>User Profile & Settings</h1>
            <p>Manage your account settings and forum contributions</p>
        </header>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $status_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="profile-grid">
            
            <!-- LEFT COLUMN: EDIT DETAILS & SECURITY -->
            <div class="profile-left">
                
                <!-- Edit Information -->
                <section class="profile-card">
                    <h2>Edit Profile Details</h2>
                    <form action="profile.php" method="POST" class="profile-form">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" name="username" id="username" class="form-input" value="<?php echo htmlspecialchars($user_info['username'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" name="email" id="email" class="form-input" value="<?php echo htmlspecialchars($user_info['email'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="barangay">Barangay</label>
                            <select name="barangay" id="barangay" class="form-input" required>
                                <option value="Bombongan" <?php echo ($user_info['barangay'] ?? '') === 'Bombongan' ? 'selected' : ''; ?>>Brgy. Bombongan</option>
                                <option value="Can-Cal-Lan" <?php echo ($user_info['barangay'] ?? '') === 'Can-Cal-Lan' ? 'selected' : ''; ?>>Brgy. Can-Cal-Lan</option>
                                <option value="Lagundi" <?php echo ($user_info['barangay'] ?? '') === 'Lagundi' ? 'selected' : ''; ?>>Brgy. Lagundi</option>
                                <option value="Maybancal" <?php echo ($user_info['barangay'] ?? '') === 'Maybancal' ? 'selected' : ''; ?>>Brgy. Maybancal</option>
                                <option value="San Guillermo" <?php echo ($user_info['barangay'] ?? '') === 'San Guillermo' ? 'selected' : ''; ?>>Brgy. San Guillermo</option>
                                <option value="San Jose" <?php echo ($user_info['barangay'] ?? '') === 'San Jose' ? 'selected' : ''; ?>>Brgy. San Jose</option>
                                <option value="San Juan" <?php echo ($user_info['barangay'] ?? '') === 'San Juan' ? 'selected' : ''; ?>>Brgy. San Juan</option>
                                <option value="San Pedro" <?php echo ($user_info['barangay'] ?? '') === 'San Pedro' ? 'selected' : ''; ?>>Brgy. San Pedro</option>
                            </select>
                        </div>

                        <button type="submit" name="update_profile" class="btn-save">Save Details</button>
                    </form>
                </section>

                <!-- Change Password -->
                <section class="profile-card">
                    <h2>Security</h2>
                    <form action="profile.php" method="POST" class="profile-form">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" name="current_password" id="current_password" class="form-input" required>
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" name="new_password" id="new_password" class="form-input" required>
                        </div>

                        <button type="submit" name="change_password" class="btn-save">Change Password</button>
                    </form>
                </section>
            </div>

            <!-- RIGHT COLUMN: MY POSTS -->
            <div class="profile-right">
                <section class="profile-card">
                    <h2>My Forum Posts</h2>

                    <?php if (!empty($my_posts)): ?>
                        <div class="my-posts-list">
                            <?php foreach ($my_posts as $post): ?>
                                <div class="my-post-item">
                                    <div class="post-info">
                                        <a href="view_post.php?id=<?php echo $post['id']; ?>" class="my-post-title">
                                            <?php echo htmlspecialchars($post['title']); ?>
                                        </a>
                                        <div class="my-post-sub">
                                            <span>📍 <?php echo htmlspecialchars($post['barangay']); ?></span>
                                            <span>🕒 <?php echo date('M d, Y', strtotime($post['created_at'])); ?></span>
                                        </div>
                                    </div>

                                    <form action="profile.php" method="POST" onsubmit="return confirm('Delete this post permanently?');">
                                        <input type="hidden" name="thread_id" value="<?php echo $post['id']; ?>">
                                        <button type="submit" name="delete_post" class="btn-delete-post">Delete</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="no-posts">You haven't published any forum topics yet.</p>
                    <?php endif; ?>
                </section>
            </div>

        </div>
    </main>

</body>
</html>
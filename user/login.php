<?php
include 'db.php';
session_start();

// Redirect if already logged in based on role
if (isset($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? '') === 'Admin') {
        header("Location: ../admin/admin.php");
    } else {
        header("Location: index.php");
    }
    exit();
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Check database connection
    if (!isset($conn) || !$conn) {
        $error_message = "Database connection error. Please verify MySQL is running.";
    } elseif (!empty($username) && !empty($password)) {
        // Automatically create users table if it doesn't exist yet
        $create_users_table = "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL UNIQUE,
            email VARCHAR(255) NOT NULL UNIQUE,
            barangay VARCHAR(100) NOT NULL DEFAULT 'San Pedro',
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) DEFAULT 'Resident',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        @mysqli_query($conn, $create_users_table);

        $stmt = mysqli_prepare($conn, "SELECT id, username, password, role, barangay FROM users WHERE username = ? OR email = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ss", $username, $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($row = mysqli_fetch_assoc($result)) {
                if (password_verify($password, $row['password'])) {
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['role'] = $row['role'];
                    $_SESSION['barangay'] = $row['barangay'];

                    // Role-Based Redirection
                    if ($row['role'] === 'Admin') {
                        header("Location: ../admin/admin.php");
                    } else {
                        header("Location: index.php");
                    }
                    exit();
                } else {
                    $error_message = "Invalid password. Please try again.";
                }
            } else {
                $error_message = "Account not found with that username or email.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $error_message = "Database query failed.";
        }
    } else {
        $error_message = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HandangKomunidad - Login</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>

    <!-- Include User Navbar -->
    <?php include 'navbar.php'; ?>

    <main class="auth-container">
        <section class="auth-card">
            <div class="auth-header">
                <h2>Welcome Back</h2>
                <p>Log in to access Morong disaster alerts & platform tools</p>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="auth-form">
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input type="text" name="username" id="username" class="form-input" placeholder="Enter your username or email" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-input" placeholder="Enter your password" required>
                </div>

                <button type="submit" name="login" class="btn-auth-submit">Login</button>
            </form>

            <div class="auth-footer">
                <p>Don't have an account yet? <a href="signup.php">Sign Up here</a></p>
            </div>
        </section>
    </main>

</body>
</html>
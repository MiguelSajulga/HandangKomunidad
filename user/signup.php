<?php
include 'db.php';
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $barangay = trim($_POST['barangay'] ?? '');
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation Checks
    if (!isset($conn) || !$conn) {
        $error_message = "Database connection error. Please verify MySQL is running.";
    } elseif (empty($username) || empty($email) || empty($barangay) || empty($password) || empty($confirm_password)) {
        $error_message = "Please fill in all required fields, including your barangay.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match. Please try again.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        // Create users table directly if missing
        $create_users_table = "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL UNIQUE,
            email VARCHAR(255) NOT NULL UNIQUE,
            barangay VARCHAR(100) NOT NULL DEFAULT 'San Pedro',
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) DEFAULT 'Resident',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        mysqli_query($conn, $create_users_table);

        // Check if username or email already exists
        $check_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? OR email = ?");
        if ($check_stmt) {
            mysqli_stmt_bind_param($check_stmt, "ss", $username, $email);
            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);

            if (mysqli_stmt_num_rows($check_stmt) > 0) {
                $error_message = "Username or Email is already registered.";
            } else {
                // Securely Hash Password
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $default_role = 'Resident';

                // Insert New User
                $insert_stmt = mysqli_prepare($conn, "INSERT INTO users (username, email, barangay, password, role) VALUES (?, ?, ?, ?, ?)");
                if ($insert_stmt) {
                    mysqli_stmt_bind_param($insert_stmt, "sssss", $username, $email, $barangay, $hashed_password, $default_role);
                    
                    if (mysqli_stmt_execute($insert_stmt)) {
                        $new_user_id = mysqli_insert_id($conn);

                        // Auto-login session start
                        $_SESSION['user_id'] = $new_user_id;
                        $_SESSION['username'] = $username;
                        $_SESSION['barangay'] = $barangay;
                        $_SESSION['role'] = $default_role;

                        header("Location: index.php");
                        exit();
                    } else {
                        $error_message = "Error creating account: " . mysqli_error($conn);
                    }
                    mysqli_stmt_close($insert_stmt);
                }
            }
            mysqli_stmt_close($check_stmt);
        } else {
            $error_message = "Database query preparation failed.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HandangKomunidad - Sign Up</title>
    <link rel="stylesheet" href="css/signup.css">
</head>
<body>

    <!-- Include User Navbar -->
    <?php include 'navbar.php'; ?>

    <main class="auth-container">
        <section class="auth-card">
            <div class="auth-header">
                <h2>Create an Account</h2>
                <p>Join HandangKomunidad for localized Morong alerts & forum discussions</p>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form action="signup.php" method="POST" class="auth-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" class="form-input" placeholder="Choose a unique username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" name="email" id="email" class="form-input" placeholder="Enter your email address" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>

                <!-- MORONG BARANGAY SELECTION DROPDOWN -->
                <div class="form-group">
                    <label for="barangay">Barangay (Morong, Rizal)</label>
                    <select name="barangay" id="barangay" class="form-input" required>
                        <option value="" disabled <?php echo empty($_POST['barangay']) ? 'selected' : ''; ?>>Select your Barangay...</option>
                        <option value="Bombongan" <?php echo (($_POST['barangay'] ?? '') === 'Bombongan') ? 'selected' : ''; ?>>Brgy. Bombongan</option>
                        <option value="Can-Cal-Lan" <?php echo (($_POST['barangay'] ?? '') === 'Can-Cal-Lan') ? 'selected' : ''; ?>>Brgy. Can-Cal-Lan (Caniogan-Calero-Lanang)</option>
                        <option value="Lagundi" <?php echo (($_POST['barangay'] ?? '') === 'Lagundi') ? 'selected' : ''; ?>>Brgy. Lagundi</option>
                        <option value="Maybancal" <?php echo (($_POST['barangay'] ?? '') === 'Maybancal') ? 'selected' : ''; ?>>Brgy. Maybancal</option>
                        <option value="San Guillermo" <?php echo (($_POST['barangay'] ?? '') === 'San Guillermo') ? 'selected' : ''; ?>>Brgy. San Guillermo</option>
                        <option value="San Jose" <?php echo (($_POST['barangay'] ?? '') === 'San Jose') ? 'selected' : ''; ?>>Brgy. San Jose</option>
                        <option value="San Juan" <?php echo (($_POST['barangay'] ?? '') === 'San Juan') ? 'selected' : ''; ?>>Brgy. San Juan</option>
                        <option value="San Pedro" <?php echo (($_POST['barangay'] ?? '') === 'San Pedro') ? 'selected' : ''; ?>>Brgy. San Pedro (Poblacion)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-input" placeholder="At least 6 characters" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-input" placeholder="Re-enter your password" required>
                </div>

                <button type="submit" name="signup" class="btn-auth-submit">Sign Up</button>
            </form>

            <div class="auth-footer">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </section>
    </main>

</body>
</html>
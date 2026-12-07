<?php
include 'db.php';
session_start();

// Security check: Redirect guests to login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$status_type = '';

// Handle New Topic Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_thread'])) {
    $user_id = $_SESSION['user_id'];
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $barangay = $_POST['barangay'] ?? $_SESSION['barangay'] ?? 'General';
    $imageData = null;

    if (!isset($conn) || !$conn) {
        $message = "Database connection error.";
        $status_type = "error";
    } elseif (!empty($title) && !empty($content)) {
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $imageData = file_get_contents($_FILES['attachment']['tmp_name']);
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO forum_threads (user_id, barangay, title, content, attachment) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            $null = NULL;
            mysqli_stmt_bind_param($stmt, "isssb", $user_id, $barangay, $title, $content, $null);

            if ($imageData !== null) {
                mysqli_stmt_send_long_data($stmt, 4, $imageData);
            }

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: forum.php");
                exit();
            } else {
                $message = "Error creating topic: " . mysqli_error($conn);
                $status_type = "error";
            }
        }
    } else {
        $message = "Please fill in all required fields.";
        $status_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Post - HandangKomunidad</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/create_topic.css">
</head>
<body>

    <!-- Include Navbar -->
    <?php include 'navbar.php'; ?>

    <main class="create-post-wrapper">
        <div class="create-post-card">
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $status_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form action="create_topic.php" method="POST" enctype="multipart/form-data" class="post-form">
                
                <!-- Title Field -->
                <div class="form-group">
                    <input type="text" name="title" id="title" class="form-input title-input" placeholder="Title..." required>
                </div>

                <!-- Text Area -->
                <div class="form-group">
                    <textarea name="content" id="content" rows="10" class="form-input text-input" placeholder="Text..." required></textarea>
                </div>

                <!-- Bottom Controls Layout -->
                <div class="form-bottom-row">
                    <!-- Left Side Controls -->
                    <div class="bottom-group-left">
                        <div class="tag-box">
                            <span class="hashtag-symbol">#</span>
                            <span class="tag-label">Barangay</span>
                        </div>
                        <input type="file" name="attachment" id="attachment" class="file-input-custom" accept="image/*">
                    </div>

                    <!-- Right Side Controls -->
                    <div class="bottom-group-right">
                        <select name="barangay" id="barangay" class="category-select" required>
                            <option value="General">General (Morong Wide)</option>
                            <option value="Bombongan">Brgy. Bombongan</option>
                            <option value="Can-Cal-Lan">Brgy. Can-Cal-Lan</option>
                            <option value="Lagundi">Brgy. Lagundi</option>
                            <option value="Maybancal">Brgy. Maybancal</option>
                            <option value="San Guillermo">Brgy. San Guillermo</option>
                            <option value="San Jose">Brgy. San Jose</option>
                            <option value="San Juan">Brgy. San Juan</option>
                            <option value="San Pedro">Brgy. San Pedro</option>
                        </select>

                        <button type="submit" name="create_thread" class="btn-post">Post</button>
                    </div>
                </div>

            </form>
        </div>
    </main>

</body>
</html>
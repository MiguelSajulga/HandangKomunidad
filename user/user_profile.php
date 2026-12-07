<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$target_user_id = intval($_GET['id'] ?? 0);

if ($target_user_id <= 0) {
    header("Location: forum.php");
    exit();
}

// Redirect if viewing own profile
if ($target_user_id === $current_user_id) {
    header("Location: profile.php");
    exit();
}

$message = '';
$status_type = '';

// Auto-create user_follows table
if (isset($conn) && $conn) {
    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS user_follows (
        id INT AUTO_INCREMENT PRIMARY KEY,
        follower_id INT NOT NULL,
        following_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY follow_unique (follower_id, following_id),
        FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE
    )");
}

// Handle Follow / Unfollow Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_follow'])) {
    if (isset($conn) && $conn) {
        $check_stmt = mysqli_prepare($conn, "SELECT id FROM user_follows WHERE follower_id = ? AND following_id = ?");
        mysqli_stmt_bind_param($check_stmt, "ii", $current_user_id, $target_user_id);
        mysqli_stmt_execute($check_stmt);
        $check_res = mysqli_stmt_get_result($check_stmt);

        if ($check_res && mysqli_num_rows($check_res) > 0) {
            $del_stmt = mysqli_prepare($conn, "DELETE FROM user_follows WHERE follower_id = ? AND following_id = ?");
            mysqli_stmt_bind_param($del_stmt, "ii", $current_user_id, $target_user_id);
            mysqli_stmt_execute($del_stmt);
            mysqli_stmt_close($del_stmt);
            $message = "Unfollowed user.";
            $status_type = "success";
        } else {
            $ins_stmt = mysqli_prepare($conn, "INSERT INTO user_follows (follower_id, following_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($ins_stmt, "ii", $current_user_id, $target_user_id);
            mysqli_stmt_execute($ins_stmt);
            mysqli_stmt_close($ins_stmt);
            $message = "Now following user!";
            $status_type = "success";
        }
        mysqli_stmt_close($check_stmt);
    }
}

// Fetch Target User Details
$target_user = null;
if (isset($conn) && $conn) {
    $stmt_user = mysqli_prepare($conn, "SELECT id, username, barangay, created_at FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt_user, "i", $target_user_id);
    mysqli_stmt_execute($stmt_user);
    $res_user = mysqli_stmt_get_result($stmt_user);
    if ($res_user && mysqli_num_rows($res_user) > 0) {
        $target_user = mysqli_fetch_assoc($res_user);
    } else {
        header("Location: forum.php");
        exit();
    }
    mysqli_stmt_close($stmt_user);

    // Follower & Following Stats
    $followers_res = @mysqli_query($conn, "SELECT COUNT(*) as count FROM user_follows WHERE following_id = $target_user_id");
    $target_user['follower_count'] = ($followers_res) ? mysqli_fetch_assoc($followers_res)['count'] : 0;

    $following_res = @mysqli_query($conn, "SELECT COUNT(*) as count FROM user_follows WHERE follower_id = $target_user_id");
    $target_user['following_count'] = ($following_res) ? mysqli_fetch_assoc($following_res)['count'] : 0;

    $is_following_res = @mysqli_query($conn, "SELECT id FROM user_follows WHERE follower_id = $current_user_id AND following_id = $target_user_id");
    $target_user['is_following'] = ($is_following_res && mysqli_num_rows($is_following_res) > 0);

    // Fetch Target User's Topics
    $user_posts = [];
    $posts_res = @mysqli_query($conn, "SELECT id, title, barangay, created_at FROM forum_threads WHERE user_id = $target_user_id ORDER BY created_at DESC");
    if ($posts_res) {
        while ($p = mysqli_fetch_assoc($posts_res)) {
            $user_posts[] = $p;
        }
    }
    $target_user['posts'] = $user_posts;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($target_user['username']); ?>'s Profile - HandangKomunidad</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/user_profile.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="user-profile-wrapper">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $status_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="user-profile-card">
            <header class="profile-header">
                <div class="avatar-box">
                    <span>👤</span>
                </div>
                <div class="user-details">
                    <h1><?php echo htmlspecialchars($target_user['username']); ?></h1>
                    <p class="barangay-tag">📍 <?php echo htmlspecialchars($target_user['barangay']); ?></p>
                    <p class="joined-date">Joined <?php echo date('M Y', strtotime($target_user['created_at'])); ?></p>
                </div>
                
                <div class="profile-actions">
                    <form action="user_profile.php?id=<?php echo $target_user_id; ?>" method="POST" class="inline-form">
                        <button type="submit" name="toggle_follow" class="btn-follow <?php echo $target_user['is_following'] ? 'following' : ''; ?>">
                            <?php echo $target_user['is_following'] ? '✓ Following' : '+ Follow'; ?>
                        </button>
                    </form>
                    <a href="messages.php?user_id=<?php echo $target_user_id; ?>" class="btn-message">💬 Message</a>
                </div>
            </header>

            <div class="stats-row">
                <div class="stat-box">
                    <strong><?php echo count($target_user['posts']); ?></strong>
                    <span>Topics</span>
                </div>
                <div class="stat-box">
                    <strong><?php echo $target_user['follower_count']; ?></strong>
                    <span>Followers</span>
                </div>
                <div class="stat-box">
                    <strong><?php echo $target_user['following_count']; ?></strong>
                    <span>Following</span>
                </div>
            </div>

            <!-- USER TOPICS FEED -->
            <section class="user-topics-section">
                <h2>Public Discussions</h2>
                <?php if (!empty($target_user['posts'])): ?>
                    <div class="posts-list">
                        <?php foreach ($target_user['posts'] as $post): ?>
                            <a href="view_post.php?id=<?php echo $post['id']; ?>" class="post-item-link">
                                <div class="post-item">
                                    <span class="post-title"><?php echo htmlspecialchars($post['title']); ?></span>
                                    <span class="post-date"><?php echo date('M d, Y', strtotime($post['created_at'])); ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="no-posts">No public topics created yet.</p>
                <?php endif; ?>
            </section>
        </div>
    </main>

</body>
</html>
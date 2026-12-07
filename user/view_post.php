<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$thread_id = intval($_GET['id'] ?? 0);
if ($thread_id <= 0) {
    header("Location: forum.php");
    exit();
}

$user_id =$_SESSION['user_id'];
$message = '';$status_type = '';

// Auto-create reactions table
if (isset($conn) &&$conn) {
    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS forum_reactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        thread_id INT NOT NULL,
        user_id INT NOT NULL,
        reaction_type VARCHAR(20) NOT NULL DEFAULT 'like',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY user_thread_unique (thread_id, user_id),
        FOREIGN KEY (thread_id) REFERENCES forum_threads(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
}

// Handle Reaction Toggle (Like / Unlike)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_reaction'])) {
    if (isset($conn) &&$conn) {
        $check_stmt = mysqli_prepare($conn, "SELECT id FROM forum_reactions WHERE thread_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($check_stmt, "ii", $thread_id,$user_id);
        mysqli_stmt_execute($check_stmt);
        $check_res = mysqli_stmt_get_result($check_stmt);

        if ($check_res && mysqli_num_rows($check_res) > 0) {
            $del_stmt = mysqli_prepare($conn, "DELETE FROM forum_reactions WHERE thread_id = ? AND user_id = ?");
            mysqli_stmt_bind_param($del_stmt, "ii", $thread_id,$user_id);
            mysqli_stmt_execute($del_stmt);
            mysqli_stmt_close($del_stmt);
        } else {
            $ins_stmt = mysqli_prepare($conn, "INSERT INTO forum_reactions (thread_id, user_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($ins_stmt, "ii", $thread_id,$user_id);
            mysqli_stmt_execute($ins_stmt);
            mysqli_stmt_close($ins_stmt);
        }
        mysqli_stmt_close($check_stmt);
    }
}

// Handle Reply / Comment Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_reply'])) {
    $reply_content = trim($_POST['reply_content']);

    if (isset($conn) && $conn && !empty($reply_content)) {
        $stmt_reply = mysqli_prepare($conn, "INSERT INTO forum_replies (thread_id, user_id, reply_content) VALUES (?, ?, ?)");
        if ($stmt_reply) {
            mysqli_stmt_bind_param($stmt_reply, "iis", $thread_id, $user_id,$reply_content);
            if (mysqli_stmt_execute($stmt_reply)) {$message = "Comment posted!";
                $status_type = "success";
            }
            mysqli_stmt_close($stmt_reply);
        }
    }
}

// Handle Edit Comment Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_reply'])) {
    $reply_id = intval($_POST['reply_id']);
    $edited_content = trim($_POST['edited_content']);

    if (isset($conn) &&$conn && $reply_id > 0 && !empty($edited_content)) {
        $stmt_edit = mysqli_prepare($conn, "UPDATE forum_replies SET reply_content = ? WHERE id = ? AND user_id = ?");
        if ($stmt_edit) {
            mysqli_stmt_bind_param($stmt_edit, "sii", $edited_content, $reply_id,$user_id);
            if (mysqli_stmt_execute($stmt_edit)) {$message = "Comment updated successfully!";
                $status_type = "success";
            } else {
                $message = "Error updating comment.";
                $status_type = "error";
            }
            mysqli_stmt_close($stmt_edit);
        }
    }
}

// Handle Delete Comment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_reply'])) {
    $reply_id = intval($_POST['reply_id']);

    if (isset($conn) && $conn &&$reply_id > 0) {
        $stmt_del = mysqli_prepare($conn, "DELETE FROM forum_replies WHERE id = ? AND user_id = ?");
        if ($stmt_del) {
            mysqli_stmt_bind_param($stmt_del, "ii", $reply_id,$user_id);
            if (mysqli_stmt_execute($stmt_del)) {$message = "Comment deleted successfully.";
                $status_type = "success";
            } else {
                $message = "Error deleting comment.";
                $status_type = "error";
            }
            mysqli_stmt_close($stmt_del);
        }
    }
}

// Fetch Thread Details
$post = null;
if (isset($conn) &&$conn) {
    $stmt = mysqli_prepare($conn, "SELECT t.*, u.username FROM forum_threads t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
    mysqli_stmt_bind_param($stmt, "i", $thread_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) > 0) {
        $post = mysqli_fetch_assoc($res);
    } else {
        header("Location: forum.php");
        exit();
    }
    mysqli_stmt_close($stmt);

    // Get Reaction Count & User Reaction Status
    $like_res = @mysqli_query($conn, "SELECT COUNT(*) as count FROM forum_reactions WHERE thread_id = $thread_id");
    $post['like_count'] = ($like_res) ? mysqli_fetch_assoc($like_res)['count'] : 0;

    $user_like_res = @mysqli_query($conn, "SELECT id FROM forum_reactions WHERE thread_id = $thread_id AND user_id =$user_id");
    $post['user_liked'] = ($user_like_res && mysqli_num_rows($user_like_res) > 0);

    // Fetch Replies
    $replies_res = @mysqli_query($conn, "SELECT r.*, u.username FROM forum_replies r JOIN users u ON r.user_id = u.id WHERE r.thread_id = $thread_id ORDER BY r.created_at ASC");
    $replies = [];
    if ($replies_res) {
        while ($r = mysqli_fetch_assoc($replies_res)) {
            $replies[] =$r;
        }
    }
    $post['replies'] =$replies;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?> - HandangKomunidad</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/view_post.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="view-post-wrapper">
        <div class="post-detail-card">
            
            <header class="post-header">
                <a href="forum.php" class="btn-back">← Back to Forum</a>
                <div class="post-meta">
                    <a href="user_profile.php?id=<?php echo $post['user_id']; ?>" class="author-profile-link">
                        <span class="author">👤 <?php echo htmlspecialchars($post['username']); ?></span>
                    </a>
                    <span class="barangay-badge">📍 <?php echo htmlspecialchars($post['barangay']); ?></span>
                    <span class="post-time">🕒 <?php echo date('M d, Y - h:i A', strtotime($post['created_at'])); ?></span>
                </div>
            </header>

            <h1 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h1>
            <p class="post-body"><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>

            <?php if (!empty($post['attachment'])): 
                $base64_image = 'data:image/jpeg;base64,' . base64_encode($post['attachment']);
            ?>
                <div class="post-image">
                    <img src="<?php echo $base64_image; ?>" alt="Post Attachment">
                </div>
            <?php endif; ?>

            <!-- REACTION & STATS BAR -->
            <div class="post-actions-bar">
                <form action="view_post.php?id=<?php echo $thread_id; ?>" method="POST" class="inline-form">
                    <button type="submit" name="toggle_reaction" class="btn-like <?php echo $post['user_liked'] ? 'liked' : ''; ?>">
                        👍 <?php echo $post['user_liked'] ? 'Liked' : 'Like'; ?> (<?php echo$post['like_count']; ?>)
                    </button>
                </form>
                <span class="comment-count-badge">💬 <?php echo count($post['replies']); ?> Comments</span>
            </div>

            <!-- COMMENTS SECTION -->
            <section class="comments-section">
                <h3>Comments & Discussion</h3>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $status_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form action="view_post.php?id=<?php echo $thread_id; ?>" method="POST" class="comment-input-form">
                    <input type="text" name="reply_content" class="form-input" placeholder="Write a comment..." required>
                    <button type="submit" name="post_reply" class="btn-send-comment">Post Comment</button>
                </form>

                <div class="comments-list">
                    <?php if (!empty($post['replies'])): ?>
                        <?php foreach ($post['replies'] as$comment): ?>
                            <div class="comment-card" id="comment-card-<?php echo $comment['id']; ?>">
                                <div class="comment-header">
                                    <a href="user_profile.php?id=<?php echo $comment['user_id']; ?>" class="author-profile-link">
                                        <strong>👤 <?php echo htmlspecialchars($comment['username']); ?></strong>
                                    </a>
                                    <div class="comment-header-right">
                                        <span class="comment-date"><?php echo date('M d, Y - h:i A', strtotime($comment['created_at'])); ?></span>
                                        <?php if (intval($comment['user_id']) === intval($user_id)): ?>
                                            <div class="comment-owner-actions">
                                                <button type="button" class="btn-comment-action btn-edit" onclick="toggleEditComment(<?php echo $comment['id']; ?>)">Edit</button>
                                                <form action="view_post.php?id=<?php echo $thread_id; ?>" method="POST" class="inline-form" onsubmit="return confirm('Delete this comment?');">
                                                    <input type="hidden" name="reply_id" value="<?php echo $comment['id']; ?>">
                                                    <button type="submit" name="delete_reply" class="btn-comment-action btn-delete">Delete</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Read View -->
                                <p class="comment-text" id="comment-text-<?php echo $comment['id']; ?>"><?php echo nl2br(htmlspecialchars($comment['reply_content'])); ?></p>

                                <!-- Edit Form View -->
                                <?php if (intval($comment['user_id']) === intval($user_id)): ?>
                                    <form action="view_post.php?id=<?php echo $thread_id; ?>" method="POST" id="edit-form-<?php echo $comment['id']; ?>" class="comment-edit-form hidden">
                                        <input type="hidden" name="reply_id" value="<?php echo $comment['id']; ?>">
                                        <input type="text" name="edited_content" class="form-input edit-input" value="<?php echo htmlspecialchars($comment['reply_content']); ?>" required>
                                        <div class="edit-form-actions">
                                            <button type="button" class="btn-comment-cancel" onclick="toggleEditComment(<?php echo $comment['id']; ?>)">Cancel</button>
                                            <button type="submit" name="edit_reply" class="btn-comment-save">Save</button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="no-comments">No comments yet. Start the conversation above!</p>
                    <?php endif; ?>
                </div>
            </section>

        </div>
    </main>

    <script>
        function toggleEditComment(commentId) {
            const textElem = document.getElementById(`comment-text-${commentId}`);
            const editForm = document.getElementById(`edit-form-${commentId}`);
            if (textElem && editForm) {
                textElem.classList.toggle('hidden');
                editForm.classList.toggle('hidden');
            }
        }
    </script>

</body>
</html>
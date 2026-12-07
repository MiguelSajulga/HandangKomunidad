<?php
include '../user/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Admin access security check
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header("Location: ../user/login.php");
    exit();
}

$message = '';$status_type = '';

// Handle Admin Delete Topic Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_topic'])) {
    $thread_id = intval($_POST['thread_id']);
    if (isset($conn) && $conn &&$thread_id > 0) {
        $stmt_del = mysqli_prepare($conn, "DELETE FROM forum_threads WHERE id = ?");
        if ($stmt_del) {
            mysqli_stmt_bind_param($stmt_del, "i", $thread_id);
            if (mysqli_stmt_execute($stmt_del)) {$message = "Topic ID #{$thread_id} deleted successfully.";
                $status_type = "success";
            } else {
                $message = "Error deleting topic: " . mysqli_error($conn);$status_type = "error";
            }
            mysqli_stmt_close($stmt_del);
        }
    }
}

// Filter and Search Logic
$search = trim($_GET['search'] ?? '');
$filter_barangay = trim($_GET['barangay'] ?? 'All');

$query = "SELECT t.id, t.title, t.content, t.barangay, t.created_at, u.username 
          FROM forum_threads t 
          JOIN users u ON t.user_id = u.id 
          WHERE 1=1";
$params = [];$types = "";

if (!empty($search)) {$query .= " AND (t.title LIKE ? OR t.content LIKE ? OR u.username LIKE ?)";
    $search_param = "\%" . $search . "%";
    $params[] =$search_param;
    $params[] =$search_param;
    $params[] =$search_param;
    $types .= "sss";
}

if ($filter_barangay !== 'All' && !empty($filter_barangay)) {$query .= " AND t.barangay = ?";
    $params[] =$filter_barangay;
    $types .= "s";
}

$query .= " ORDER BY t.created_at DESC";

$topics = [];
if (isset($conn) &&$conn) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $stmt_fetch = mysqli_prepare($conn,$query);
    if ($stmt_fetch && !empty($params)) {
        mysqli_stmt_bind_param($stmt_fetch, $types, ...$params);
    }
    if ($stmt_fetch) {
        mysqli_stmt_execute($stmt_fetch);
        $res = mysqli_stmt_get_result($stmt_fetch);
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $thread_id =$row['id'];
                $reply_res = @mysqli_query($conn, "SELECT COUNT(*) as count FROM forum_replies WHERE thread_id = $thread_id");
                $row['reply_count'] = ($reply_res) ? mysqli_fetch_assoc($reply_res)['count'] : 0;
                $topics[] =$row;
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
    <title>Forum Moderation - HandangKomunidad</title>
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
                <h1>Forum Post Moderation</h1>
                <p class="subtitle">Monitor community forum topics and remove rule-violating posts</p>
            </header>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $status_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- FILTER & SEARCH TOOLBAR -->
            <section class="toolbar-card">
                <form action="forum_control.php" method="GET" class="filter-form">
                    <div class="filter-group">
                        <input type="text" name="search" class="form-input" placeholder="Search headline, text, or author..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>

                    <div class="filter-group">
                        <select name="barangay" class="form-input" onchange="this.form.submit()">
                            <option value="All" <?php echo $filter_barangay === 'All' ? 'selected' : ''; ?>>All Barangays</option>
                            <option value="General" <?php echo $filter_barangay === 'General' ? 'selected' : ''; ?>>General</option>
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
                    <a href="forum_control.php" class="btn-reset">Reset</a>
                </form>
            </section>

            <!-- FORUM POSTS TABLE -->
            <section class="workspace-card full-width">
                <div class="table-container">
                    <table class="accounts-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Author</th>
                                <th>Barangay</th>
                                <th>Topic Headline & Content Preview</th>
                                <th>Replies</th>
                                <th>Posted Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($topics)): ?>
                                <?php foreach ($topics as$topic): ?>
                                    <tr>
                                        <td>#<?php echo $topic['id']; ?></td>
                                        <td><strong>👤 <?php echo htmlspecialchars($topic['username']); ?></strong></td>
                                        <td><span class="location-badge">📍 <?php echo htmlspecialchars($topic['barangay']); ?></span></td>
                                        <td>
                                            <a href="../user/view_post.php?id=<?php echo $topic['id']; ?>" target="_blank" style="text-decoration:none; color:inherit;">
                                                <strong><?php echo htmlspecialchars($topic['title']); ?></strong>
                                            </a>
                                            <p style="margin:4px 0 0 0; font-size:0.85rem; color:#64748b;">
                                                <?php 
                                                    $text = htmlspecialchars($topic['content']);
                                                    echo (strlen($text) > 90) ? substr($text, 0, 90) . '...' :$text;
                                                ?>
                                            </p>
                                        </td>
                                        <td>💬 <?php echo $topic['reply_count']; ?></td>
                                        <td><?php echo date('M d, Y - h:i A', strtotime($topic['created_at'])); ?></td>
                                        <td class="action-cells">
                                            <a href="../user/view_post.php?id=<?php echo $topic['id']; ?>" target="_blank" class="btn-action-role" style="text-decoration:none;">
                                                View
                                            </a>
                                            <button type="button" class="btn-action-delete" onclick="openDeleteTopicModal(<?php echo $topic['id']; ?>, '<?php echo htmlspecialchars($topic['title'], ENT_QUOTES); ?>')">
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="empty-table">No forum posts found matching your filter criteria.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <!-- DELETE TOPIC MODAL -->
    <div id="deleteTopicModal" class="modal-overlay hidden">
        <div class="modal-card">
            <div class="modal-header">
                <h3>Confirm Topic Deletion</h3>
            </div>
            <div class="modal-body">
                <p id="deleteTopicModalText">Are you sure you want to delete this forum post?</p>
            </div>
            <form action="forum_control.php" method="POST" id="deleteTopicForm">
                <input type="hidden" name="thread_id" id="modalThreadId">
                <div class="modal-actions">
                    <button type="button" class="btn-modal-cancel" onclick="closeDeleteTopicModal()">Cancel</button>
                    <button type="submit" name="delete_topic" class="btn-modal-confirm">Delete Topic</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openDeleteTopicModal(threadId, title) {
            document.getElementById('modalThreadId').value = threadId;
            document.getElementById('deleteTopicModalText').innerText = `Are you sure you want to permanently delete topic #${threadId} ("${title}") for violating rules?`;
            document.getElementById('deleteTopicModal').classList.remove('hidden');
        }

        function closeDeleteTopicModal() {
            document.getElementById('deleteTopicModal').classList.add('hidden');
        }
    </script>

</body>
</html>
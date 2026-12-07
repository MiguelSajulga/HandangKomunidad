<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$search = trim($_GET['search'] ?? '');
$filter_barangay = trim($_GET['barangay'] ?? 'All');

$query = "SELECT t.id, t.user_id, t.title, t.content, t.barangay, t.created_at, u.username FROM forum_threads t JOIN users u ON t.user_id = u.id WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (t.title LIKE ? OR t.content LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if ($filter_barangay !== 'All' && !empty($filter_barangay)) {
    $query .= " AND t.barangay = ?";
    $params[] = $filter_barangay;
    $types .= "s";
}

$query .= " ORDER BY t.created_at DESC";

$latest_topics = [];
if (isset($conn) && $conn) {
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
                $thread_id = $row['id'];
                
                $reply_count_res = @mysqli_query($conn, "SELECT COUNT(*) as count FROM forum_replies WHERE thread_id = $thread_id");
                $row['reply_count'] = ($reply_count_res) ? mysqli_fetch_assoc($reply_count_res)['count'] : 0;

                $latest_topics[] = $row;
            }
        }
    }
}

$top_topics = [];
if (isset($conn) && $conn) {
    $top_query = "SELECT t.id, t.title, t.barangay, COUNT(r.id) as total_replies 
                  FROM forum_threads t 
                  LEFT JOIN forum_replies r ON t.id = r.thread_id 
                  GROUP BY t.id 
                  ORDER BY total_replies DESC, t.created_at DESC LIMIT 5";
    $top_res = @mysqli_query($conn, $top_query);
    if ($top_res) {
        while ($top_row = mysqli_fetch_assoc($top_res)) {
            $top_topics[] = $top_row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum - HandangKomunidad</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/forum.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="forum-wrapper">

        <section class="forum-subbar">
            <div class="subbar-left">
                <a href="create_topic.php" class="btn-subbar">+ Create</a>
                <button type="button" class="btn-subbar" onclick="toggleFilterDropdown()">🔍 Filter</button>
            </div>

            <form action="forum.php" method="GET" class="subbar-search">
                <input type="text" name="search" class="search-input" placeholder="🔍 Search topics..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="hidden"></button>
            </form>
        </section>

        <div id="filterDropdown" class="filter-dropdown-bar hidden">
            <form action="forum.php" method="GET" class="filter-dropdown-form">
                <label>Barangay Filter:</label>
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
                <a href="forum.php" class="btn-reset">Reset</a>
            </form>
        </div>

        <div class="forum-main-grid">
            
            <section class="latest-topics-column">
                <h2 class="column-title">Latest Topics</h2>

                <?php if (!empty($latest_topics)): ?>
                    <?php foreach ($latest_topics as $topic): ?>
                        <article class="topic-card">
                            <div class="topic-meta">
                                <a href="user_profile.php?id=<?php echo $topic['user_id']; ?>" class="author-profile-link">
                                    <span class="author">👤 <?php echo htmlspecialchars($topic['username']); ?></span>
                                </a>
                                <span class="barangay-badge">📍 <?php echo htmlspecialchars($topic['barangay']); ?></span>
                                <span class="post-time"><?php echo date('M d, Y - h:i A', strtotime($topic['created_at'])); ?></span>
                            </div>

                            <a href="view_post.php?id=<?php echo $topic['id']; ?>" class="topic-card-link">
                                <h3 class="topic-title"><?php echo htmlspecialchars($topic['title']); ?></h3>
                                
                                <p class="topic-content">
                                    <?php 
                                        $previewText = htmlspecialchars($topic['content']);
                                        echo (strlen($previewText) > 120) ? substr($previewText, 0, 120) . '...' : $previewText; 
                                    ?>
                                </p>

                                <div class="topic-footer">
                                    <span class="reply-count">💬 <?php echo $topic['reply_count']; ?> Replies</span>
                                </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-feed-card">
                        <p>No discussion topics found matching your criteria.</p>
                    </div>
                <?php endif; ?>
            </section>

            <aside class="top-topics-column">
                <h2 class="column-title">Top Topics</h2>

                <div class="top-topics-card">
                    <?php if (!empty($top_topics)): ?>
                        <ul class="top-topics-list">
                            <?php foreach ($top_topics as $top): ?>
                                <li>
                                    <a href="view_post.php?id=<?php echo $top['id']; ?>" class="top-item-link">
                                        <div class="top-item">
                                            <span class="top-title"><?php echo htmlspecialchars($top['title']); ?></span>
                                            <div class="top-sub">
                                                <span class="top-brgy">📍 <?php echo htmlspecialchars($top['barangay']); ?></span>
                                                <span class="top-count">💬 <?php echo $top['total_replies']; ?></span>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="no-top">No active topics yet.</p>
                    <?php endif; ?>
                </div>
            </aside>

        </div>
    </main>

    <script>
        function toggleFilterDropdown() {
            document.getElementById('filterDropdown').classList.toggle('hidden');
        }
    </script>

</body>
</html>
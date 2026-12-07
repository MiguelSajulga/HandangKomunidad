<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$chat_user_id = intval($_GET['user_id'] ?? 0);
$message = '';
$status_type = '';

// Auto-create direct_messages table
if (isset($conn) && $conn) {
    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS direct_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        receiver_id INT NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
    )");
}

// Handle Sending Message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $msg_text = trim($_POST['message']);
    if (isset($conn) && $conn && $chat_user_id > 0 && !empty($msg_text)) {
        $stmt_send = mysqli_prepare($conn, "INSERT INTO direct_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        if ($stmt_send) {
            mysqli_stmt_bind_param($stmt_send, "iis", $current_user_id, $chat_user_id, $msg_text);
            mysqli_stmt_execute($stmt_send);
            mysqli_stmt_close($stmt_send);
            header("Location: messages.php?user_id=" . $chat_user_id);
            exit();
        }
    }
}

// Fetch Conversation Contact List
$contacts = [];
if (isset($conn) && $conn) {
    $contacts_query = "SELECT DISTINCT u.id, u.username, u.barangay FROM users u 
                       JOIN (
                           SELECT receiver_id AS contact_id FROM direct_messages WHERE sender_id = $current_user_id
                           UNION
                           SELECT sender_id AS contact_id FROM direct_messages WHERE receiver_id = $current_user_id
                           UNION
                           SELECT following_id AS contact_id FROM user_follows WHERE follower_id = $current_user_id
                       ) c ON u.id = c.contact_id WHERE u.id != $current_user_id";
    $contacts_res = @mysqli_query($conn, $contacts_query);
    if ($contacts_res) {
        while ($c = mysqli_fetch_assoc($contacts_res)) {
            $contacts[] = $c;
        }
    }
}

// Fetch Active Chat Messages
$active_chat_user = null;
$messages = [];
if ($chat_user_id > 0 && isset($conn) && $conn) {
    // Get chat user info
    $stmt_u = mysqli_prepare($conn, "SELECT id, username, barangay FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt_u, "i", $chat_user_id);
    mysqli_stmt_execute($stmt_u);
    $res_u = mysqli_stmt_get_result($stmt_u);
    if ($res_u && mysqli_num_rows($res_u) > 0) {
        $active_chat_user = mysqli_fetch_assoc($res_u);
    }
    mysqli_stmt_close($stmt_u);

    // Fetch conversation thread
    if ($active_chat_user) {
        $stmt_m = mysqli_prepare($conn, "SELECT * FROM direct_messages 
                                        WHERE (sender_id = ? AND receiver_id = ?) 
                                           OR (sender_id = ? AND receiver_id = ?) 
                                        ORDER BY created_at ASC");
        mysqli_stmt_bind_param($stmt_m, "iiii", $current_user_id, $chat_user_id, $chat_user_id, $current_user_id);
        mysqli_stmt_execute($stmt_m);
        $res_m = mysqli_stmt_get_result($stmt_m);
        if ($res_m) {
            while ($m = mysqli_fetch_assoc($res_m)) {
                $messages[] = $m;
            }
        }
        mysqli_stmt_close($stmt_m);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Direct Messages - HandangKomunidad</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/messages.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="messages-wrapper">
        <div class="messages-card">
            
            <!-- LEFT CONTACTS SIDEBAR -->
            <aside class="contacts-sidebar">
                <h3>Conversations</h3>
                <?php if (!empty($contacts)): ?>
                    <ul class="contacts-list">
                        <?php foreach ($contacts as $contact): ?>
                            <li>
                                <a href="messages.php?user_id=<?php echo $contact['id']; ?>" class="contact-item <?php echo $chat_user_id === intval($contact['id']) ? 'active' : ''; ?>">
                                    <div class="contact-name">👤 <?php echo htmlspecialchars($contact['username']); ?></div>
                                    <div class="contact-brgy">📍 <?php echo htmlspecialchars($contact['barangay']); ?></div>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="no-contacts">Follow users or visit a profile to start messaging!</p>
                <?php endif; ?>
            </aside>

            <!-- RIGHT CHAT PANEL -->
            <section class="chat-panel">
                <?php if ($active_chat_user): ?>
                    <header class="chat-header">
                        <h2>Chat with <a href="user_profile.php?id=<?php echo $active_chat_user['id']; ?>"><?php echo htmlspecialchars($active_chat_user['username']); ?></a></h2>
                        <span class="chat-brgy">📍 <?php echo htmlspecialchars($active_chat_user['barangay']); ?></span>
                    </header>

                    <div class="chat-box" id="chatBox">
                        <?php if (!empty($messages)): ?>
                            <?php foreach ($messages as $msg): ?>
                                <div class="message-bubble <?php echo intval($msg['sender_id']) === $current_user_id ? 'sent' : 'received'; ?>">
                                    <p class="msg-text"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                                    <span class="msg-time"><?php echo date('h:i A', strtotime($msg['created_at'])); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="no-messages">No message history yet. Say hello!</p>
                        <?php endif; ?>
                    </div>

                    <form action="messages.php?user_id=<?php echo $chat_user_id; ?>" method="POST" class="chat-input-form">
                        <input type="text" name="message" class="form-input chat-input" placeholder="Type a message..." required autocomplete="off">
                        <button type="submit" name="send_message" class="btn-send">Send</button>
                    </form>
                <?php else: ?>
                    <div class="empty-chat-state">
                        <p>💬 Select a contact on the left or visit a user's profile to start chatting.</p>
                    </div>
                <?php endif; ?>
            </section>

        </div>
    </main>

    <script>
        const chatBox = document.getElementById('chatBox');
        if (chatBox) {
            chatBox.scrollTop = chatBox.scrollHeight;
        }
    </script>

</body>
</html>
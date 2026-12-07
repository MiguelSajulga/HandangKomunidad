<!-- Link Admin Sidebar Stylesheet -->
<link rel="stylesheet" href="cssadmin/sidebar.css">

<aside class="admin-sidebar">
    <div class="sidebar-header">
        <h2>HK Admin</h2>
        <span class="user-id">ID: <?php echo htmlspecialchars($_SESSION['user_id'] ?? '1001101'); ?></span>
    </div>

    <nav class="sidebar-nav">
        <a href="admin.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin.php') ? 'active' : ''; ?>">Dashboard</a>
        <a href="forum_control.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'forum_control.php') ? 'active' : ''; ?>">Forum Control</a>
        <a href="shelters.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'shelters.php') ? 'active' : ''; ?>">Shelters</a>
        <a href="hotlines.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'hotlines.php') ? 'active' : ''; ?>">Hotlines</a>
        <a href="accounts.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'accounts.php') ? 'active' : ''; ?>">Accounts</a>
    </nav>

    <div class="sidebar-footer">
        <a href="../user/logout.php" class="btn-logout">Logout</a>
    </div>
</aside>
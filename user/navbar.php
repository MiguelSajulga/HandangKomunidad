<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['user_id']);
?>
<!-- Link the dedicated Navbar CSS stylesheet inside the css/ folder -->
<link rel="stylesheet" href="css/navbara.css">

<nav class="user-navbar">
    <div class="nav-brand">
        <a href="index.php" class="logo">HK</a>
    </div>

    <!-- Mobile Hamburger Toggle Button -->
    <button class="hamburger" id="hamburgerBtn" aria-label="Toggle Menu" onclick="toggleMobileMenu()">
        ☰
    </button>

    <!-- Navigation Links & Actions -->
    <div class="nav-container" id="navContainer">
        <div class="nav-menu">
            <a href="index.php">Home</a>
            <a href="forum.php">Forum</a>
            <a href="messages.php">Messages</a>
            <a href="map.php">Map & Hotlines</a>
        </div>

        <div class="nav-actions">
            <?php if ($is_logged_in): ?>
                <a href="profile.php" class="user-welcome-link">
                    <span class="user-welcome">Hi, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Resident'); ?></span>
                </a>
                <a href="logout.php" class="btn-auth btn-logout">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn-auth">Login</a>
                <a href="signup.php" class="btn-auth btn-signup">Sign Up</a>
            <?php endif; ?>

            <!-- Settings Dropdown -->
            <div class="settings-dropdown">
                <button class="btn-settings" aria-label="Settings Menu" onclick="toggleSettingsMenu()">⚙</button>
                <div id="settingsMenu" class="dropdown-content hidden">
                    <label for="langSelect">Language:</label>
                    <select id="langSelect" onchange="changeLanguage(this.value)">
                        <option value="en">English</option>
                        <option value="tl">Tagalog</option>
                    </select>

                    <button type="button" onclick="toggleTheme()" class="btn-theme">Toggle Dark Mode</button>
                </div>
            </div>
        </div>
    </div>
</nav>

<script>
    function toggleMobileMenu() {
        document.getElementById('navContainer').classList.toggle('active');
    }

    function toggleSettingsMenu() {
        document.getElementById('settingsMenu').classList.toggle('hidden');
    }
</script>
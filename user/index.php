<?php
// Include database connection
include 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HandangKomunidad - Morong Preparedness Hub</title>
    <!-- Page Stylesheet -->
    <link rel="stylesheet" href="css/index.css">
</head>
<body>

    <!-- Include Responsive User Navbar -->
    <?php include 'navbar.php'; ?>

    <!-- HERO SECTION -->
    <header class="hero-section">
        <div class="hero-content">
            <h1 class="hero-title">HandangKomunidad</h1>
            <p class="hero-subtitle">
                A community-driven disaster preparedness platform bridging official LGU advisories and grassroots response in Morong, Rizal.
            </p>
            <div class="hero-actions">
                <a href="map.php" class="btn-hero btn-map">📍 Evacuation Area</a>
                <a href="map.php#hotlines" class="btn-hero btn-hotlines">📞 Emergency Hotlines</a>
            </div>
        </div>
    </header>

    <!-- LATEST ADVISORIES & NEWS FEED -->
    <main class="main-container">
        <section class="advisories-section">
            <h2 class="section-title">Latest Advisories and Announcements</h2>

            <div class="advisories-grid">
                <?php
                $result = false;

                if (isset($conn) && $conn) {
                    mysqli_report(MYSQLI_REPORT_OFF);
                    // Fetch latest advisories
                    $query = "SELECT * FROM advisories ORDER BY created_at DESC LIMIT 6";
                    $result = @mysqli_query($conn, $query);
                }

                if ($result && mysqli_num_rows($result) > 0):
                    while ($row = mysqli_fetch_assoc($result)): 
                        $badge_class = 'badge-notice';
                        if ($row['severity'] === 'Urgent') $badge_class = 'badge-urgent';
                        if ($row['severity'] === 'Warning') $badge_class = 'badge-warning';
                ?>
                    <article class="advisory-card">
                        <div class="card-header">
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo htmlspecialchars($row['severity']); ?>
                            </span>
                            <span class="location-tag">📍 <?php echo htmlspecialchars($row['municipality']); ?></span>
                        </div>
                        
                        <h3 class="card-title"><?php echo htmlspecialchars($row['title']); ?></h3>
                        <p class="card-body"><?php echo nl2br(htmlspecialchars($row['content'])); ?></p>

                        <!-- DISPLAY DATABASE BLOB ATTACHMENT WITH CLICK TO EXPAND -->
                        <?php if (!empty($row['attachment'])): 
                            $base64_image = 'data:image/jpeg;base64,' . base64_encode($row['attachment']);
                        ?>
                            <div class="card-attachment" onclick="openLightbox('<?php echo $base64_image; ?>')">
                                <img src="<?php echo $base64_image; ?>" alt="Advisory Attachment" class="advisory-img">
                                <div class="image-overlay-hint">🔍 Click to Expand</div>
                            </div>
                        <?php endif; ?>

                        <span class="timestamp">Posted: <?php echo date('M d, Y - h:i A', strtotime($row['created_at'])); ?></span>
                    </article>
                <?php 
                    endwhile; 
                else: 
                ?>
                    <!-- Clean Empty State when database is empty -->
                    <div class="no-advisories">
                        <p>📢 No active advisories or announcements posted for Morong at this time.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- LIGHTBOX IMAGE EXPAND MODAL -->
    <div id="imageLightbox" class="lightbox-overlay hidden" onclick="closeLightbox()">
        <span class="lightbox-close">&times;</span>
        <img id="lightboxImage" class="lightbox-content" src="" alt="Expanded View">
    </div>

    <script>
        function openLightbox(imageSrc) {
            document.getElementById('lightboxImage').src = imageSrc;
            document.getElementById('imageLightbox').classList.remove('hidden');
        }

        function closeLightbox() {
            document.getElementById('imageLightbox').classList.add('hidden');
        }
    </script>

</body>
</html>
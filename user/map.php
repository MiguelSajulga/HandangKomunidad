<?php
include 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$search = trim($_GET['search'] ?? '');
$filter_barangay = trim($_GET['barangay'] ?? 'All');

// Fetch Map Locations (Only real database entries)
$shelters = [];
if (isset($conn) && $conn) {$s_query = "SELECT * FROM evacuation_shelters WHERE 1=1";
    if ($filter_barangay !== 'All' && !empty($filter_barangay)) {$s_query .= " AND barangay = '" . mysqli_real_escape_string($conn,$filter_barangay) . "'";
    }
    $s_res = @mysqli_query($conn,$s_query);
    if ($s_res) {
        while ($row = mysqli_fetch_assoc($s_res)) {
            $shelters[] =$row;
        }
    }
}

// Fetch Emergency Hotlines (Only real database entries)
$hotlines = [];
if (isset($conn) && $conn) {$h_query = "SELECT * FROM emergency_hotlines WHERE 1=1";
    if (!empty($search)) {
        $esc_s = mysqli_real_escape_string($conn, $search);$h_query .= " AND (department LIKE '%$esc_s%' OR description LIKE '%$esc_s\%' OR contact_number LIKE '\%$esc_s%')";
    }
    if ($filter_barangay !== 'All' && !empty($filter_barangay)) {$h_query .= " AND (barangay = '" . mysqli_real_escape_string($conn,$filter_barangay) . "' OR barangay = 'Morong Wide')";
    }
    $h_res = @mysqli_query($conn,$h_query);
    if ($h_res) {
        while ($h = mysqli_fetch_assoc($h_res)) {
            $hotlines[] =$h;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evacuation Map & Hotlines - HandangKomunidad</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/map.css">

    <!-- LEAFLET MAP CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- HTML2PDF LIBRARY FOR PDF DOWNLOAD -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="map-page-wrapper" id="pdfExportContainer">
        <header class="map-header" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
            <div>
                <h1>Morong Evacuation Map & Emergency Hotlines</h1>
                <p>Locate safe evacuation shelters, active flood/landslide risk zones, and municipal response hotlines.</p>
            </div>
            <button type="button" class="btn-filter-submit" onclick="downloadMapPDF()" style="background-color: var(--color-hover-brown); display: inline-flex; align-items: center; gap: 6px;">
                📄 Download Map & Hotlines (PDF)
            </button>
        </header>

        <!-- FILTER BAR -->
        <section class="map-toolbar" data-html2canvas-ignore="true">
            <form action="map.php" method="GET" class="map-filter-form">
                <div class="filter-item">
                    <label>Barangay Filter:</label>
                    <select name="barangay" class="form-input" onchange="this.form.submit()">
                        <option value="All" <?php echo $filter_barangay === 'All' ? 'selected' : ''; ?>>All Barangays (Morong Wide)</option>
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

                <div class="filter-item">
                    <label>Search Directory:</label>
                    <input type="text" name="search" class="form-input" placeholder="Search hotline or shelter..." value="<?php echo htmlspecialchars($search); ?>">
                </div>

                <button type="submit" class="btn-filter-submit">Apply Filter</button>
                <a href="map.php" class="btn-reset">Reset</a>
            </form>
        </section>

        <!-- MAP CONTAINER -->
        <section class="map-container-card">
            <div class="map-card-header">
                <h2>📍 Interactive Barangay Hazard & Shelter Map</h2>
                <div class="map-legend">
                    <span class="legend-item"><span class="color-dot dot-safe"></span> Safe Shelter Area</span>
                    <span class="legend-item"><span class="color-dot dot-moderate"></span> Moderate Warning Zone</span>
                    <span class="legend-item"><span class="color-dot dot-high"></span> High Risk Hazard Zone</span>
                </div>
            </div>
            
            <div id="morongMap"></div>
        </section>

        <!-- HOTLINES DIRECTORY -->
        <section class="hotlines-section">
            <h2>📞 Emergency Directory & Hotlines</h2>

            <?php if (!empty($hotlines)): ?>
                <div class="hotlines-grid">
                    <?php foreach ($hotlines as$hotline): ?>
                        <article class="hotline-card">
                            <div class="hotline-card-header">
                                <h3><?php echo htmlspecialchars($hotline['department']); ?></h3>
                                <span class="brgy-badge">📍 <?php echo htmlspecialchars($hotline['barangay']); ?></span>
                            </div>
                            <p class="hotline-number">☎️ <a href="tel:<?php echo htmlspecialchars($hotline['contact_number']); ?>"><?php echo htmlspecialchars($hotline['contact_number']); ?></a></p>
                            <p class="hotline-desc"><?php echo htmlspecialchars($hotline['description']); ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="background:#ffffff; padding:20px; border-radius:8px; text-align:center; color:#8F8389; font-weight:bold;">
                    No official emergency hotlines found matching your search.
                </div>
            <?php endif; ?>
        </section>
    </main>

    <!-- LEAFLET MAP RENDERING & PDF EXPORT SCRIPT -->
    <script>
        const brgyCoordinates = {
            'All': { lat: 14.5126, lng: 121.2372, zoom: 13 },
            'San Pedro': { lat: 14.5126, lng: 121.2372, zoom: 16 },
            'San Jose': { lat: 14.5160, lng: 121.2340, zoom: 16 },
            'San Juan': { lat: 14.5090, lng: 121.2390, zoom: 16 },
            'Lagundi': { lat: 14.5241, lng: 121.2295, zoom: 15 },
            'Maybancal': { lat: 14.5050, lng: 121.2410, zoom: 15 },
            'Bombongan': { lat: 14.5290, lng: 121.2480, zoom: 15 },
            'Can-Cal-Lan': { lat: 14.5180, lng: 121.2260, zoom: 15 },
            'San Guillermo': { lat: 14.5380, lng: 121.2520, zoom: 15 }
        };

        const activeBrgy = "<?php echo htmlspecialchars($filter_barangay); ?>";
        const centerView = brgyCoordinates[activeBrgy] || brgyCoordinates['All'];

        // Initialize Map & Zoom
        const map = L.map('morongMap', { preferCanvas: true }).setView([centerView.lat, centerView.lng], centerView.zoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '© OpenStreetMap contributors | HandangKomunidad Morong'
        }).addTo(map);

        // Load Database Shelters & Risk Areas
        const locations = <?php echo json_encode($shelters); ?>;

        if (locations.length > 0) {
            locations.forEach(loc => {
                let colorHex = '#10b981'; // Green for Safe
                if (loc.risk_level === 'High') {
                    colorHex = '#ef4444'; // Red for High Risk
                } else if (loc.risk_level === 'Moderate') {
                    colorHex = '#f59e0b'; // Yellow for Moderate Risk
                }

                // Draw Risk Area Overlay
                L.circle([parseFloat(loc.latitude), parseFloat(loc.longitude)], {
                    color: colorHex,
                    fillColor: colorHex,
                    fillOpacity: 0.35,
                    radius: (loc.risk_level === 'Safe') ? 220 : 400
                }).addTo(map);

                // Add Marker
                const marker = L.marker([parseFloat(loc.latitude), parseFloat(loc.longitude)]).addTo(map);
                
                const popupContent = `
                    <div class="map-popup">
                        <h3 style="margin:0 0 4px 0; font-size:1rem;">${loc.name}</h3>
                        <p style="margin:0 0 6px 0; font-size:0.85rem; color:#64748b;">📍 Brgy. ${loc.barangay}</p>
                        <p style="margin:0 0 4px 0; font-size:0.85rem;"><strong>Status:</strong> <span style="color:${colorHex}; font-weight:bold;">${loc.risk_level} (${loc.status})</span></p>
                        ${loc.capacity > 0 ? `<p style="margin:0 0 4px 0; font-size:0.85rem;"><strong>Capacity:</strong> ${loc.capacity} Persons</p>` : ''}
                        ${loc.contact_number && loc.contact_number !== 'N/A' ? `<p style="margin:0; font-size:0.85rem;">📞 ${loc.contact_number}</p>` : ''}
                    </div>
                `;
                
                marker.bindPopup(popupContent);
            });
        }

        // FUNCTION TO GENERATE AND DOWNLOAD PDF
        function downloadMapPDF() {
            const element = document.getElementById('pdfExportContainer');
            const opt = {
                margin:       0.3,
                filename:     'Morong_Evacuation_Map_and_Hotlines.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true },
                jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
            };

            html2pdf().set(opt).from(element).save();
        }
    </script>

</body>
</html>
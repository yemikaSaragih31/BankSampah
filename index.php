<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$conn = getDBConnection();

// Get all active waste bank locations
$locations_query = "SELECT * FROM lokasi_bank_sampah WHERE status = 'aktif' ORDER BY nama";
$locations_result = $conn->query($locations_query);
$locations = [];
while ($row = $locations_result->fetch_assoc()) {
    $locations[] = $row;
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Bank Sampah Medan - Sistem Bank Sampah</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        #map {
            height: 600px;
            width: 100%;
            border-radius: 8px;
            margin-top: 20px;
        }
        .location-info {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .location-info h3 {
            margin-top: 0;
            color: #2c5530;
        }
        .location-list {
            max-height: 600px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>🗺️ Peta Penyebaran Bank Sampah di Medan</h1>
        
        <div class="grid-2">
            <div>
                <h2>Daftar Lokasi Bank Sampah</h2>
                <div class="location-list">
                    <?php foreach ($locations as $location): ?>
                        <div class="location-info" data-lat="<?php echo $location['latitude']; ?>" data-lng="<?php echo $location['longitude']; ?>">
                            <h3><?php echo htmlspecialchars($location['nama']); ?></h3>
                            <p><strong>Alamat:</strong> <?php echo htmlspecialchars($location['alamat']); ?></p>
                            <p><strong>Jam Operasional:</strong> <?php echo htmlspecialchars($location['jam_operasional']); ?></p>
                            <?php if ($location['no_telp']): ?>
                                <p><strong>Telepon:</strong> <?php echo htmlspecialchars($location['no_telp']); ?></p>
                            <?php endif; ?>
                            <?php if ($location['deskripsi']): ?>
                                <p><?php echo htmlspecialchars($location['deskripsi']); ?></p>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-primary" onclick="focusLocation(<?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?>)">
                                Lihat di Peta
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div>
                <h2>Peta Interaktif</h2>
                <div id="map"></div>
            </div>
        </div>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Initialize map centered on Medan
        const map = L.map('map').setView([3.5952, 98.6722], 12);
        
        // Add OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
        
        // Add markers for each location
        const locations = <?php echo json_encode($locations); ?>;
        const markers = [];
        
        locations.forEach(location => {
            const marker = L.marker([parseFloat(location.latitude), parseFloat(location.longitude)])
                .addTo(map)
                .bindPopup(`
                    <b>${location.nama}</b><br>
                    ${location.alamat}<br>
                    <strong>Jam:</strong> ${location.jam_operasional}<br>
                    ${location.no_telp ? '<strong>Telp:</strong> ' + location.no_telp + '<br>' : ''}
                    <a href="pesan_mobil.php?lokasi_id=${location.id}" class="btn-link">Pesan Mobil</a>
                `);
            markers.push(marker);
        });
        
        // Function to focus on a location
        function focusLocation(lat, lng) {
            map.setView([lat, lng], 15);
            // Find and open the marker popup
            markers.forEach(marker => {
                const markerLat = marker.getLatLng().lat;
                const markerLng = marker.getLatLng().lng;
                if (Math.abs(markerLat - lat) < 0.0001 && Math.abs(markerLng - lng) < 0.0001) {
                    marker.openPopup();
                }
            });
        }
    </script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>


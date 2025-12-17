<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';
$id = $_GET['id'] ?? 0;

// Get location data
$stmt = $conn->prepare("SELECT * FROM lokasi_bank_sampah WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: kelola_lokasi.php');
    exit();
}

$location = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'] ?? '';
    $alamat = $_POST['alamat'] ?? '';
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $no_telp = $_POST['no_telp'] ?? '';
    $jam_operasional = $_POST['jam_operasional'] ?? '';
    $status = $_POST['status'] ?? 'aktif';
    
    if (empty($nama) || empty($alamat) || empty($latitude) || empty($longitude)) {
        $error = 'Silakan isi semua field yang wajib!';
    } else {
        $stmt = $conn->prepare("UPDATE lokasi_bank_sampah SET nama = ?, alamat = ?, latitude = ?, longitude = ?, deskripsi = ?, no_telp = ?, jam_operasional = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssddssssi", $nama, $alamat, $latitude, $longitude, $deskripsi, $no_telp, $jam_operasional, $status, $id);
        
        if ($stmt->execute()) {
            $success = 'Lokasi berhasil diperbarui!';
            header('refresh:2;url=kelola_lokasi.php');
        } else {
            $error = 'Terjadi kesalahan saat memperbarui lokasi!';
        }
        $stmt->close();
    }
    
    // Refresh location data
    $stmt = $conn->prepare("SELECT * FROM lokasi_bank_sampah WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $location = $result->fetch_assoc();
    $stmt->close();
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lokasi - Admin</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        #map {
            height: 400px;
            width: 100%;
            border-radius: 8px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <h1>📍 Edit Lokasi Bank Sampah</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="form">
            <div class="form-group">
                <label for="nama">Nama Lokasi *</label>
                <input type="text" id="nama" name="nama" required class="form-control" value="<?php echo htmlspecialchars($location['nama']); ?>">
            </div>
            
            <div class="form-group">
                <label for="alamat">Alamat *</label>
                <textarea id="alamat" name="alamat" rows="3" required class="form-control"><?php echo htmlspecialchars($location['alamat']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Pilih Lokasi di Peta *</label>
                <div id="map"></div>
                <input type="hidden" id="latitude" name="latitude" required value="<?php echo $location['latitude']; ?>">
                <input type="hidden" id="longitude" name="longitude" required value="<?php echo $location['longitude']; ?>">
                <small>Koordinat: <span id="coords"><?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?></span></small>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="no_telp">No. Telepon</label>
                    <input type="text" id="no_telp" name="no_telp" class="form-control" value="<?php echo htmlspecialchars($location['no_telp']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="jam_operasional">Jam Operasional</label>
                    <input type="text" id="jam_operasional" name="jam_operasional" class="form-control" value="<?php echo htmlspecialchars($location['jam_operasional']); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" class="form-control"><?php echo htmlspecialchars($location['deskripsi']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="aktif" <?php echo $location['status'] == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="tidak_aktif" <?php echo $location['status'] == 'tidak_aktif' ? 'selected' : ''; ?>>Tidak Aktif</option>
                </select>
            </div>
            
            <div class="action-buttons">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="kelola_lokasi.php" class="btn btn-warning">Batal</a>
            </div>
        </form>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Initialize map
        const lat = <?php echo $location['latitude']; ?>;
        const lng = <?php echo $location['longitude']; ?>;
        const map = L.map('map').setView([lat, lng], 15);
        
        // Add OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
        
        let marker = L.marker([lat, lng]).addTo(map);
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');
        const coordsSpan = document.getElementById('coords');
        
        // Handle map click
        map.on('click', function(e) {
            const newLat = e.latlng.lat;
            const newLng = e.latlng.lng;
            
            latInput.value = newLat;
            lngInput.value = newLng;
            coordsSpan.textContent = newLat.toFixed(6) + ', ' + newLng.toFixed(6);
            
            marker.setLatLng([newLat, newLng]);
        });
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



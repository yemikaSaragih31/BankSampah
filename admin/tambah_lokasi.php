<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';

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
        $stmt = $conn->prepare("INSERT INTO lokasi_bank_sampah (nama, alamat, latitude, longitude, deskripsi, no_telp, jam_operasional, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssddssss", $nama, $alamat, $latitude, $longitude, $deskripsi, $no_telp, $jam_operasional, $status);
        
        if ($stmt->execute()) {
            $success = 'Lokasi berhasil ditambahkan!';
            header('refresh:2;url=kelola_lokasi.php');
        } else {
            $error = 'Terjadi kesalahan saat menambahkan lokasi!';
        }
        $stmt->close();
    }
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Lokasi - Admin</title>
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
        <h1>📍 Tambah Lokasi Bank Sampah</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="form">
            <div class="form-group">
                <label for="nama">Nama Lokasi *</label>
                <input type="text" id="nama" name="nama" required class="form-control" placeholder="Contoh: Bank Sampah Medan Selayang">
            </div>
            
            <div class="form-group">
                <label for="alamat">Alamat *</label>
                <textarea id="alamat" name="alamat" rows="3" required class="form-control" placeholder="Masukkan alamat lengkap"></textarea>
            </div>
            
            <div class="form-group">
                <label>Pilih Lokasi di Peta *</label>
                <div id="map"></div>
                <input type="hidden" id="latitude" name="latitude" required>
                <input type="hidden" id="longitude" name="longitude" required>
                <small>Koordinat: <span id="coords">Belum dipilih</span></small>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="no_telp">No. Telepon</label>
                    <input type="text" id="no_telp" name="no_telp" class="form-control" placeholder="081234567890">
                </div>
                
                <div class="form-group">
                    <label for="jam_operasional">Jam Operasional</label>
                    <input type="text" id="jam_operasional" name="jam_operasional" class="form-control" placeholder="08:00 - 17:00">
                </div>
            </div>
            
            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" class="form-control" placeholder="Deskripsi lokasi bank sampah"></textarea>
            </div>
            
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="aktif">Aktif</option>
                    <option value="tidak_aktif">Tidak Aktif</option>
                </select>
            </div>
            
            <div class="action-buttons">
                <button type="submit" class="btn btn-primary">Simpan Lokasi</button>
                <a href="kelola_lokasi.php" class="btn btn-warning">Batal</a>
            </div>
        </form>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Initialize map centered on Medan
        const map = L.map('map').setView([3.5952, 98.6722], 13);
        
        // Add OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
        
        let marker = null;
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');
        const coordsSpan = document.getElementById('coords');
        
        // Handle map click
        map.on('click', function(e) {
            const lat = e.latlng.lat;
            const lng = e.latlng.lng;
            
            latInput.value = lat;
            lngInput.value = lng;
            coordsSpan.textContent = lat.toFixed(6) + ', ' + lng.toFixed(6);
            
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng]).addTo(map);
            }
        });
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



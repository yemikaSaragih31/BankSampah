<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$error = '';
$success = '';

$conn = getDBConnection();

// Get locations for dropdown
$locations_query = "SELECT id, nama FROM lokasi_bank_sampah WHERE status = 'aktif' ORDER BY nama";
$locations_result = $conn->query($locations_query);
$locations = [];
while ($row = $locations_result->fetch_assoc()) {
    $locations[] = $row;
}

// Get user info
$user_id = getCurrentUserId();
$user_query = "SELECT alamat FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();
$default_alamat = $user['alamat'] ?? '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lokasi_id = $_POST['lokasi_id'] ?? null;
    $alamat_pengambilan = $_POST['alamat_pengambilan'] ?? '';
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';
    $tanggal_pengambilan = $_POST['tanggal_pengambilan'] ?? '';
    $waktu_pengambilan = $_POST['waktu_pengambilan'] ?? '';
    $jenis_sampah = $_POST['jenis_sampah'] ?? '';
    $estimasi_berat = $_POST['estimasi_berat'] ?? 0;
    $catatan = $_POST['catatan'] ?? '';
    
    if (empty($alamat_pengambilan) || empty($latitude) || empty($longitude) || empty($tanggal_pengambilan) || empty($waktu_pengambilan)) {
        $error = 'Silakan isi semua field yang wajib dan pilih lokasi di peta!';
    } else {
        // Insert booking
        $stmt = $conn->prepare("INSERT INTO pemesanan_mobil (user_id, lokasi_id, alamat_pengambilan, latitude, longitude, tanggal_pengambilan, waktu_pengambilan, jenis_sampah, estimasi_berat, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisddsssds", $user_id, $lokasi_id, $alamat_pengambilan, $latitude, $longitude, $tanggal_pengambilan, $waktu_pengambilan, $jenis_sampah, $estimasi_berat, $catatan);
        
        if ($stmt->execute()) {
            $pemesanan_id = $conn->insert_id;
            
            // Create default payment record
            $harga = $estimasi_berat > 0 ? $estimasi_berat * 5000 : 25000; // Default pricing
            $payment_stmt = $conn->prepare("INSERT INTO pembayaran (pemesanan_id, jumlah) VALUES (?, ?)");
            $payment_stmt->bind_param("id", $pemesanan_id, $harga);
            $payment_stmt->execute();
            $payment_stmt->close();
            
            $success = 'Pemesanan berhasil! Silakan cek di halaman Pesanan Saya.';
            header('refresh:2;url=pesanan_saya.php');
        } else {
            $error = 'Terjadi kesalahan saat memproses pemesanan!';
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
    <title>Pesan Mobil Pengangkut - Sistem Bank Sampah</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        #map {
            height: 400px;
            width: 100%;
            border-radius: 8px;
            margin-top: 10px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>🚚 Pesan Mobil Pengangkut Sampah</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="form">
            <div class="form-group">
                <label for="lokasi_id">Tujuan Bank Sampah (Opsional)</label>
                <select id="lokasi_id" name="lokasi_id" class="form-control">
                    <option value="">Pilih Bank Sampah Tujuan</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?php echo $loc['id']; ?>"><?php echo htmlspecialchars($loc['nama']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="alamat_pengambilan">Alamat Pengambilan *</label>
                <textarea id="alamat_pengambilan" name="alamat_pengambilan" rows="3" required class="form-control" placeholder="Masukkan alamat lengkap pengambilan sampah"><?php echo htmlspecialchars($default_alamat); ?></textarea>
                <small>Klik pada peta di bawah untuk memilih lokasi atau ketik alamat manual</small>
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
                    <label for="tanggal_pengambilan">Tanggal Pengambilan *</label>
                    <input type="date" id="tanggal_pengambilan" name="tanggal_pengambilan" required class="form-control" min="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="waktu_pengambilan">Waktu Pengambilan *</label>
                    <input type="time" id="waktu_pengambilan" name="waktu_pengambilan" required class="form-control">
                </div>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="jenis_sampah">Jenis Sampah</label>
                    <select id="jenis_sampah" name="jenis_sampah" class="form-control">
                        <option value="">Pilih Jenis Sampah</option>
                        <option value="organik">Organik</option>
                        <option value="anorganik">Anorganik</option>
                        <option value="campuran">Campuran</option>
                        <option value="plastik">Plastik</option>
                        <option value="kertas">Kertas</option>
                        <option value="logam">Logam</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="estimasi_berat">Estimasi Berat (kg)</label>
                    <input type="number" id="estimasi_berat" name="estimasi_berat" step="0.1" min="0" class="form-control" placeholder="Contoh: 10.5">
                </div>
            </div>
            
            <div class="form-group">
                <label for="catatan">Catatan Tambahan</label>
                <textarea id="catatan" name="catatan" rows="3" class="form-control" placeholder="Catatan khusus untuk driver..."></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Pesan Mobil</button>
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
            
            // Update hidden inputs
            latInput.value = lat;
            lngInput.value = lng;
            coordsSpan.textContent = lat.toFixed(6) + ', ' + lng.toFixed(6);
            
            // Update or create marker
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng]).addTo(map);
            }
        });
        
        // Try to get user's location
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                map.setView([lat, lng], 15);
            });
        }
    </script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>


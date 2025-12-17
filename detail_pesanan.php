<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();
$order_id = $_GET['id'] ?? 0;

// Get order details
$order_query = "SELECT pm.*, ls.nama as lokasi_nama, ls.alamat as lokasi_alamat, ls.latitude as lokasi_lat, ls.longitude as lokasi_lng,
                 p.jumlah as total_pembayaran, p.status as status_pembayaran, p.metode_pembayaran, p.bukti_pembayaran,
                 j.tanggal as jadwal_tanggal, j.waktu as jadwal_waktu, j.driver_nama, j.no_kendaraan, j.status as jadwal_status
                 FROM pemesanan_mobil pm
                 LEFT JOIN lokasi_bank_sampah ls ON pm.lokasi_id = ls.id
                 LEFT JOIN pembayaran p ON pm.id = p.pemesanan_id
                 LEFT JOIN jadwal_pengangkutan j ON pm.id = j.pemesanan_id
                 WHERE pm.id = ? AND pm.user_id = ?";
$stmt = $conn->prepare($order_query);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: pesanan_saya.php');
    exit();
}

$order = $result->fetch_assoc();
$stmt->close();
closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan - Sistem Bank Sampah</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="assets/css/style.css">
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
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>📄 Detail Pesanan #<?php echo $order['id']; ?></h1>
        
        <div class="card">
            <div class="card-header">
                <h2>Status Pesanan</h2>
                <span class="badge badge-<?php echo str_replace('_', '-', $order['status']); ?>">
                    <?php 
                    $status_labels = [
                        'pending' => 'Menunggu Konfirmasi',
                        'dikonfirmasi' => 'Dikonfirmasi',
                        'dalam_perjalanan' => 'Dalam Perjalanan',
                        'selesai' => 'Selesai',
                        'dibatalkan' => 'Dibatalkan'
                    ];
                    echo $status_labels[$order['status']] ?? $order['status'];
                    ?>
                </span>
            </div>
            
            <div class="grid-2">
                <div>
                    <h3>Informasi Pengambilan</h3>
                    <p><strong>Alamat:</strong> <?php echo htmlspecialchars($order['alamat_pengambilan']); ?></p>
                    <p><strong>Koordinat:</strong> <?php echo $order['latitude']; ?>, <?php echo $order['longitude']; ?></p>
                    <p><strong>Tanggal:</strong> <?php echo date('d/m/Y', strtotime($order['tanggal_pengambilan'])); ?></p>
                    <p><strong>Waktu:</strong> <?php echo date('H:i', strtotime($order['waktu_pengambilan'])); ?></p>
                    <?php if ($order['jenis_sampah']): ?>
                        <p><strong>Jenis Sampah:</strong> <?php echo htmlspecialchars($order['jenis_sampah']); ?></p>
                    <?php endif; ?>
                    <?php if ($order['estimasi_berat']): ?>
                        <p><strong>Estimasi Berat:</strong> <?php echo number_format($order['estimasi_berat'], 2); ?> kg</p>
                    <?php endif; ?>
                </div>
                
                <div>
                    <h3>Informasi Tujuan</h3>
                    <?php if ($order['lokasi_nama']): ?>
                        <p><strong>Bank Sampah:</strong> <?php echo htmlspecialchars($order['lokasi_nama']); ?></p>
                        <p><strong>Alamat:</strong> <?php echo htmlspecialchars($order['lokasi_alamat']); ?></p>
                    <?php else: ?>
                        <p>Tidak ada tujuan bank sampah tertentu</p>
                    <?php endif; ?>
                    
                    <h3 style="margin-top: 20px;">Informasi Pembayaran</h3>
                    <p><strong>Total:</strong> Rp <?php echo number_format($order['total_pembayaran'] ?? 0, 0, ',', '.'); ?></p>
                    <p><strong>Status:</strong> 
                        <span class="badge badge-<?php echo $order['status_pembayaran'] ?? 'pending'; ?>">
                            <?php 
                            $payment_labels = [
                                'pending' => 'Menunggu Pembayaran',
                                'lunas' => 'Lunas',
                                'gagal' => 'Gagal'
                            ];
                            echo $payment_labels[$order['status_pembayaran']] ?? 'Menunggu Pembayaran';
                            ?>
                        </span>
                    </p>
                    <?php if ($order['metode_pembayaran']): ?>
                        <p><strong>Metode:</strong> <?php echo ucfirst(str_replace('_', ' ', $order['metode_pembayaran'])); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($order['jadwal_tanggal']): ?>
                <div style="margin-top: 20px;">
                    <h3>Jadwal Pengangkutan</h3>
                    <p><strong>Tanggal:</strong> <?php echo date('d/m/Y', strtotime($order['jadwal_tanggal'])); ?></p>
                    <p><strong>Waktu:</strong> <?php echo date('H:i', strtotime($order['jadwal_waktu'])); ?></p>
                    <?php if ($order['driver_nama']): ?>
                        <p><strong>Driver:</strong> <?php echo htmlspecialchars($order['driver_nama']); ?></p>
                    <?php endif; ?>
                    <?php if ($order['no_kendaraan']): ?>
                        <p><strong>No. Kendaraan:</strong> <?php echo htmlspecialchars($order['no_kendaraan']); ?></p>
                    <?php endif; ?>
                    <p><strong>Status Jadwal:</strong> 
                        <span class="badge badge-<?php echo str_replace('_', '-', $order['jadwal_status']); ?>">
                            <?php 
                            $schedule_labels = [
                                'terjadwal' => 'Terjadwal',
                                'berlangsung' => 'Berlangsung',
                                'selesai' => 'Selesai',
                                'dibatalkan' => 'Dibatalkan'
                            ];
                            echo $schedule_labels[$order['jadwal_status']] ?? $order['jadwal_status'];
                            ?>
                        </span>
                    </p>
                </div>
            <?php endif; ?>
            
            <?php if ($order['catatan']): ?>
                <div style="margin-top: 20px;">
                    <h3>Catatan</h3>
                    <p><?php echo htmlspecialchars($order['catatan']); ?></p>
                </div>
            <?php endif; ?>
            
            <div style="margin-top: 20px;">
                <h3>Lokasi di Peta</h3>
                <div id="map"></div>
            </div>
        </div>
        
        <div style="margin-top: 20px;">
            <a href="pesanan_saya.php" class="btn btn-warning">Kembali</a>
            <?php if ($order['status'] == 'pending' && ($order['status_pembayaran'] ?? 'pending') == 'pending'): ?>
                <a href="pembayaran.php?id=<?php echo $order['id']; ?>" class="btn btn-primary">Bayar Sekarang</a>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Initialize map
        const map = L.map('map').setView([<?php echo $order['latitude']; ?>, <?php echo $order['longitude']; ?>], 13);
        
        // Add OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
        
        // Add pickup location marker
        L.marker([<?php echo $order['latitude']; ?>, <?php echo $order['longitude']; ?>])
            .addTo(map)
            .bindPopup('<b>Lokasi Pengambilan</b><br><?php echo addslashes($order['alamat_pengambilan']); ?>')
            .openPopup();
        
        <?php if ($order['lokasi_lat'] && $order['lokasi_lng']): ?>
        // Add destination marker
        L.marker([<?php echo $order['lokasi_lat']; ?>, <?php echo $order['lokasi_lng']; ?>], {
            icon: L.icon({
                iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-green.png',
                iconSize: [25, 41],
                iconAnchor: [12, 41]
            })
        })
            .addTo(map)
            .bindPopup('<b><?php echo addslashes($order['lokasi_nama']); ?></b><br><?php echo addslashes($order['lokasi_alamat']); ?>');
        
        // Fit map to show both markers
        const group = new L.featureGroup([
            L.marker([<?php echo $order['latitude']; ?>, <?php echo $order['longitude']; ?>]),
            L.marker([<?php echo $order['lokasi_lat']; ?>, <?php echo $order['lokasi_lng']; ?>])
        ]);
        map.fitBounds(group.getBounds().pad(0.1));
        <?php endif; ?>
    </script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>



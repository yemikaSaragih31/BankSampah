<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();

// Get user orders
$orders_query = "SELECT pm.*, ls.nama as lokasi_nama, ls.alamat as lokasi_alamat, 
                 p.jumlah as total_pembayaran, p.status as status_pembayaran, p.metode_pembayaran,
                 j.tanggal as jadwal_tanggal, j.waktu as jadwal_waktu, j.driver_nama, j.no_kendaraan, j.status as jadwal_status
                 FROM pemesanan_mobil pm
                 LEFT JOIN lokasi_bank_sampah ls ON pm.lokasi_id = ls.id
                 LEFT JOIN pembayaran p ON pm.id = p.pemesanan_id
                 LEFT JOIN jadwal_pengangkutan j ON pm.id = j.pemesanan_id
                 WHERE pm.user_id = ?
                 ORDER BY pm.created_at DESC";
$stmt = $conn->prepare($orders_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
$stmt->close();
closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Sistem Bank Sampah</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>📋 Pesanan Saya</h1>
        
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <h3>Belum ada pesanan</h3>
                <p>Anda belum membuat pesanan pengangkutan sampah.</p>
                <a href="pesan_mobil.php" class="btn btn-primary">Pesan Mobil Sekarang</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="card">
                        <div class="card-header">
                            <h2>Pesanan #<?php echo $order['id']; ?></h2>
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
                                <p><strong>Tanggal:</strong> <?php echo date('d/m/Y', strtotime($order['tanggal_pengambilan'])); ?></p>
                                <p><strong>Waktu:</strong> <?php echo date('H:i', strtotime($order['waktu_pengambilan'])); ?></p>
                                <?php if ($order['jenis_sampah']): ?>
                                    <p><strong>Jenis Sampah:</strong> <?php echo htmlspecialchars($order['jenis_sampah']); ?></p>
                                <?php endif; ?>
                                <?php if ($order['estimasi_berat']): ?>
                                    <p><strong>Estimasi Berat:</strong> <?php echo number_format($order['estimasi_berat'], 2); ?> kg</p>
                                <?php endif; ?>
                                <?php if ($order['lokasi_nama']): ?>
                                    <p><strong>Tujuan Bank Sampah:</strong> <?php echo htmlspecialchars($order['lokasi_nama']); ?></p>
                                <?php endif; ?>
                            </div>
                            
                            <div>
                                <h3>Informasi Pembayaran</h3>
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
                                    <p><strong>Metode:</strong> <?php echo ucfirst($order['metode_pembayaran']); ?></p>
                                <?php endif; ?>
                                
                                <?php if ($order['jadwal_tanggal']): ?>
                                    <h3 style="margin-top: 20px;">Jadwal Pengangkutan</h3>
                                    <p><strong>Tanggal:</strong> <?php echo date('d/m/Y', strtotime($order['jadwal_tanggal'])); ?></p>
                                    <p><strong>Waktu:</strong> <?php echo date('H:i', strtotime($order['jadwal_waktu'])); ?></p>
                                    <?php if ($order['driver_nama']): ?>
                                        <p><strong>Driver:</strong> <?php echo htmlspecialchars($order['driver_nama']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($order['no_kendaraan']): ?>
                                        <p><strong>No. Kendaraan:</strong> <?php echo htmlspecialchars($order['no_kendaraan']); ?></p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if ($order['catatan']): ?>
                            <div style="margin-top: 15px;">
                                <strong>Catatan:</strong> <?php echo htmlspecialchars($order['catatan']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="action-buttons" style="margin-top: 20px;">
                            <?php if ($order['status'] == 'pending'): ?>
                                <a href="pembayaran.php?id=<?php echo $order['id']; ?>" class="btn btn-primary">Bayar Sekarang</a>
                                <a href="batal_pesanan.php?id=<?php echo $order['id']; ?>" class="btn btn-danger" onclick="return confirm('Yakin ingin membatalkan pesanan?')">Batalkan Pesanan</a>
                            <?php elseif ($order['status_pembayaran'] == 'pending' && $order['status'] != 'dibatalkan'): ?>
                                <a href="pembayaran.php?id=<?php echo $order['id']; ?>" class="btn btn-primary">Bayar Sekarang</a>
                            <?php endif; ?>
                            <a href="detail_pesanan.php?id=<?php echo $order['id']; ?>" class="btn btn-success">Lihat Detail</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>



<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

$conn = getDBConnection();

// Get statistics
$stats = [];

// Total users
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$stats['total_users'] = $result->fetch_assoc()['total'];

// Total locations
$result = $conn->query("SELECT COUNT(*) as total FROM lokasi_bank_sampah WHERE status = 'aktif'");
$stats['total_locations'] = $result->fetch_assoc()['total'];

// Total orders
$result = $conn->query("SELECT COUNT(*) as total FROM pemesanan_mobil");
$stats['total_orders'] = $result->fetch_assoc()['total'];

// Pending orders
$result = $conn->query("SELECT COUNT(*) as total FROM pemesanan_mobil WHERE status = 'pending'");
$stats['pending_orders'] = $result->fetch_assoc()['total'];

// Completed orders
$result = $conn->query("SELECT COUNT(*) as total FROM pemesanan_mobil WHERE status = 'selesai'");
$stats['completed_orders'] = $result->fetch_assoc()['total'];

// Total revenue
$result = $conn->query("SELECT SUM(jumlah) as total FROM pembayaran WHERE status = 'lunas'");
$revenue = $result->fetch_assoc()['total'];
$stats['total_revenue'] = $revenue ?? 0;

// Recent orders
$recent_orders_query = "SELECT pm.*, u.nama as user_nama, u.email as user_email 
                       FROM pemesanan_mobil pm
                       JOIN users u ON pm.user_id = u.id
                       ORDER BY pm.created_at DESC LIMIT 10";
$recent_orders_result = $conn->query($recent_orders_query);
$recent_orders = [];
while ($row = $recent_orders_result->fetch_assoc()) {
    $recent_orders[] = $row;
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Bank Sampah</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <h1>📊 Dashboard Admin</h1>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Pengguna</h3>
                <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
            </div>
            <div class="stat-card">
                <h3>Lokasi Bank Sampah</h3>
                <div class="stat-value"><?php echo number_format($stats['total_locations']); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Pesanan</h3>
                <div class="stat-value"><?php echo number_format($stats['total_orders']); ?></div>
            </div>
            <div class="stat-card">
                <h3>Pesanan Pending</h3>
                <div class="stat-value"><?php echo number_format($stats['pending_orders']); ?></div>
            </div>
            <div class="stat-card">
                <h3>Pesanan Selesai</h3>
                <div class="stat-value"><?php echo number_format($stats['completed_orders']); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Pendapatan</h3>
                <div class="stat-value">Rp <?php echo number_format($stats['total_revenue'], 0, ',', '.'); ?></div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2>Pesanan Terbaru</h2>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pengguna</th>
                        <th>Tanggal Pengambilan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_orders)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center;">Tidak ada pesanan</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo htmlspecialchars($order['user_nama']); ?><br><small><?php echo htmlspecialchars($order['user_email']); ?></small></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($order['tanggal_pengambilan'] . ' ' . $order['waktu_pengambilan'])); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo str_replace('_', '-', $order['status']); ?>">
                                        <?php 
                                        $status_labels = [
                                            'pending' => 'Pending',
                                            'dikonfirmasi' => 'Dikonfirmasi',
                                            'dalam_perjalanan' => 'Dalam Perjalanan',
                                            'selesai' => 'Selesai',
                                            'dibatalkan' => 'Dibatalkan'
                                        ];
                                        echo $status_labels[$order['status']] ?? $order['status'];
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="kelola_pesanan.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">Kelola</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="grid-3" style="margin-top: 30px;">
            <a href="kelola_lokasi.php" class="card" style="text-decoration: none; text-align: center;">
                <h2>📍 Kelola Lokasi</h2>
                <p>Kelola lokasi bank sampah</p>
            </a>
            <a href="kelola_pesanan.php" class="card" style="text-decoration: none; text-align: center;">
                <h2>📋 Kelola Pesanan</h2>
                <p>Kelola semua pesanan</p>
            </a>
            <a href="kelola_pembayaran.php" class="card" style="text-decoration: none; text-align: center;">
                <h2>💳 Kelola Pembayaran</h2>
                <p>Verifikasi pembayaran</p>
            </a>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



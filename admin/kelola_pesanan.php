<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'] ?? 0;
    $status = $_POST['status'] ?? '';
    
    $stmt = $conn->prepare("UPDATE pemesanan_mobil SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $order_id);
    if ($stmt->execute()) {
        $success = 'Status pesanan berhasil diperbarui!';
    } else {
        $error = 'Gagal memperbarui status pesanan!';
    }
    $stmt->close();
}

// Get order details if ID is provided
$order = null;
$order_id = $_GET['id'] ?? 0;
if ($order_id) {
    $order_query = "SELECT pm.*, u.nama as user_nama, u.email as user_email, u.no_telp as user_telp,
                   ls.nama as lokasi_nama, p.jumlah as total_pembayaran, p.status as payment_status
                   FROM pemesanan_mobil pm
                   JOIN users u ON pm.user_id = u.id
                   LEFT JOIN lokasi_bank_sampah ls ON pm.lokasi_id = ls.id
                   LEFT JOIN pembayaran p ON pm.id = p.pemesanan_id
                   WHERE pm.id = ?";
    $stmt = $conn->prepare($order_query);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
    }
    $stmt->close();
}

// Get all orders if no specific order
if (!$order) {
    $orders_query = "SELECT pm.*, u.nama as user_nama, u.email as user_email,
                    ls.nama as lokasi_nama, p.status as payment_status
                    FROM pemesanan_mobil pm
                    JOIN users u ON pm.user_id = u.id
                    LEFT JOIN lokasi_bank_sampah ls ON pm.lokasi_id = ls.id
                    LEFT JOIN pembayaran p ON pm.id = p.pemesanan_id
                    ORDER BY pm.created_at DESC";
    $orders_result = $conn->query($orders_query);
    $orders = [];
    while ($row = $orders_result->fetch_assoc()) {
        $orders[] = $row;
    }
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <h1>📋 Kelola Pesanan</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div style="margin-bottom: 20px;">
            <a href="dashboard.php" class="btn btn-warning">Kembali ke Dashboard</a>
            <a href="kelola_jadwal.php" class="btn btn-primary">Kelola Jadwal Pengangkutan</a>
        </div>
        
        <?php if ($order): ?>
            <!-- Order Detail View -->
            <div class="card">
                <div class="card-header">
                    <h2>Detail Pesanan #<?php echo $order['id']; ?></h2>
                </div>
                
                <div class="grid-2">
                    <div>
                        <h3>Informasi Pengguna</h3>
                        <p><strong>Nama:</strong> <?php echo htmlspecialchars($order['user_nama']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($order['user_email']); ?></p>
                        <?php if ($order['user_telp']): ?>
                            <p><strong>Telepon:</strong> <?php echo htmlspecialchars($order['user_telp']); ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <h3>Informasi Pesanan</h3>
                        <p><strong>Status:</strong> 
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
                        </p>
                        <p><strong>Alamat Pengambilan:</strong> <?php echo htmlspecialchars($order['alamat_pengambilan']); ?></p>
                        <p><strong>Tanggal:</strong> <?php echo date('d/m/Y', strtotime($order['tanggal_pengambilan'])); ?></p>
                        <p><strong>Waktu:</strong> <?php echo date('H:i', strtotime($order['waktu_pengambilan'])); ?></p>
                        <?php if ($order['lokasi_nama']): ?>
                            <p><strong>Tujuan:</strong> <?php echo htmlspecialchars($order['lokasi_nama']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <form method="POST" action="" style="margin-top: 20px;">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <div class="form-group">
                        <label for="status">Ubah Status Pesanan</label>
                        <select id="status" name="status" class="form-control" required>
                            <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="dikonfirmasi" <?php echo $order['status'] == 'dikonfirmasi' ? 'selected' : ''; ?>>Dikonfirmasi</option>
                            <option value="dalam_perjalanan" <?php echo $order['status'] == 'dalam_perjalanan' ? 'selected' : ''; ?>>Dalam Perjalanan</option>
                            <option value="selesai" <?php echo $order['status'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                            <option value="dibatalkan" <?php echo $order['status'] == 'dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                        </select>
                    </div>
                    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                    <a href="kelola_pesanan.php" class="btn btn-warning">Kembali ke Daftar</a>
                    <a href="kelola_jadwal.php?pesanan_id=<?php echo $order['id']; ?>" class="btn btn-success">Kelola Jadwal</a>
                </form>
            </div>
        <?php else: ?>
            <!-- Orders List View -->
            <div class="card">
                <div class="card-header">
                    <h2>Daftar Semua Pesanan</h2>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pengguna</th>
                            <th>Alamat Pengambilan</th>
                            <th>Tanggal/Waktu</th>
                            <th>Status</th>
                            <th>Pembayaran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">Tidak ada pesanan</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $ord): ?>
                                <tr>
                                    <td>#<?php echo $ord['id']; ?></td>
                                    <td><?php echo htmlspecialchars($ord['user_nama']); ?><br><small><?php echo htmlspecialchars($ord['user_email']); ?></small></td>
                                    <td><?php echo htmlspecialchars(substr($ord['alamat_pengambilan'], 0, 50)) . '...'; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($ord['tanggal_pengambilan'] . ' ' . $ord['waktu_pengambilan'])); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo str_replace('_', '-', $ord['status']); ?>">
                                            <?php 
                                            $status_labels = [
                                                'pending' => 'Pending',
                                                'dikonfirmasi' => 'Dikonfirmasi',
                                                'dalam_perjalanan' => 'Dalam Perjalanan',
                                                'selesai' => 'Selesai',
                                                'dibatalkan' => 'Dibatalkan'
                                            ];
                                            echo $status_labels[$ord['status']] ?? $ord['status'];
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $ord['payment_status'] ?? 'pending'; ?>">
                                            <?php echo $ord['payment_status'] == 'lunas' ? 'Lunas' : 'Pending'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="?id=<?php echo $ord['id']; ?>" class="btn btn-sm btn-primary">Kelola</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



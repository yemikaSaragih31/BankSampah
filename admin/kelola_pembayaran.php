<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';

// Handle payment verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_payment'])) {
    $payment_id = $_POST['payment_id'] ?? 0;
    $status = $_POST['status'] ?? 'pending';
    
    if ($status == 'lunas') {
        $tanggal_pembayaran = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("UPDATE pembayaran SET status = ?, tanggal_pembayaran = ? WHERE id = ?");
        $stmt->bind_param("ssi", $status, $tanggal_pembayaran, $payment_id);
    } else {
        $stmt = $conn->prepare("UPDATE pembayaran SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $payment_id);
    }
    
    if ($stmt->execute()) {
        $success = 'Status pembayaran berhasil diperbarui!';
    } else {
        $error = 'Gagal memperbarui status pembayaran!';
    }
    $stmt->close();
}

// Get all payments
$payments_query = "SELECT p.*, pm.id as order_id, pm.alamat_pengambilan, u.nama as user_nama, u.email as user_email
                  FROM pembayaran p
                  JOIN pemesanan_mobil pm ON p.pemesanan_id = pm.id
                  JOIN users u ON pm.user_id = u.id
                  ORDER BY p.created_at DESC";
$payments_result = $conn->query($payments_query);
$payments = [];
while ($row = $payments_result->fetch_assoc()) {
    $payments[] = $row;
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pembayaran - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <h1>💳 Kelola Pembayaran</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div style="margin-bottom: 20px;">
            <a href="dashboard.php" class="btn btn-warning">Kembali ke Dashboard</a>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2>Daftar Pembayaran</h2>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pesanan</th>
                        <th>Pengguna</th>
                        <th>Jumlah</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Bukti</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">Tidak ada pembayaran</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td>#<?php echo $payment['id']; ?></td>
                                <td>#<?php echo $payment['order_id']; ?><br><small><?php echo htmlspecialchars(substr($payment['alamat_pengambilan'], 0, 30)) . '...'; ?></small></td>
                                <td><?php echo htmlspecialchars($payment['user_nama']); ?><br><small><?php echo htmlspecialchars($payment['user_email']); ?></small></td>
                                <td><strong>Rp <?php echo number_format($payment['jumlah'], 0, ',', '.'); ?></strong></td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $payment['metode_pembayaran'])); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $payment['status']; ?>">
                                        <?php 
                                        $status_labels = [
                                            'pending' => 'Menunggu Verifikasi',
                                            'lunas' => 'Lunas',
                                            'gagal' => 'Gagal'
                                        ];
                                        echo $status_labels[$payment['status']] ?? $payment['status'];
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($payment['bukti_pembayaran']): ?>
                                        <a href="../<?php echo htmlspecialchars($payment['bukti_pembayaran']); ?>" target="_blank" class="btn btn-sm btn-primary">Lihat</a>
                                    <?php else: ?>
                                        <span>-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($payment['status'] == 'pending'): ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                            <input type="hidden" name="status" value="lunas">
                                            <button type="submit" name="verify_payment" class="btn btn-sm btn-success" onclick="return confirm('Verifikasi pembayaran ini sebagai lunas?')">Verifikasi</button>
                                        </form>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                            <input type="hidden" name="status" value="gagal">
                                            <button type="submit" name="verify_payment" class="btn btn-sm btn-danger" onclick="return confirm('Tandai pembayaran ini sebagai gagal?')">Tolak</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                            <select name="status" class="form-control" style="display: inline-block; width: auto; padding: 4px 8px;" onchange="this.form.submit()">
                                                <option value="pending" <?php echo $payment['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="lunas" <?php echo $payment['status'] == 'lunas' ? 'selected' : ''; ?>>Lunas</option>
                                                <option value="gagal" <?php echo $payment['status'] == 'gagal' ? 'selected' : ''; ?>>Gagal</option>
                                            </select>
                                            <input type="hidden" name="verify_payment" value="1">
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();
$order_id = $_GET['id'] ?? 0;

$error = '';
$success = '';

// Get order details
$order_query = "SELECT pm.*, p.id as payment_id, p.jumlah, p.status as payment_status, p.metode_pembayaran, p.bukti_pembayaran
                FROM pemesanan_mobil pm
                LEFT JOIN pembayaran p ON pm.id = p.pemesanan_id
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

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? 'tunai';
    $bukti_pembayaran = '';
    
    // Handle file upload
    if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/bukti_pembayaran/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_ext = pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION);
        $file_name = 'payment_' . $order_id . '_' . time() . '.' . $file_ext;
        $file_path = $upload_dir . $file_name;
        
        $allowed_exts = ['jpg', 'jpeg', 'png', 'pdf'];
        if (in_array(strtolower($file_ext), $allowed_exts)) {
            if (move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], $file_path)) {
                $bukti_pembayaran = $file_path;
            } else {
                $error = 'Gagal mengupload bukti pembayaran!';
            }
        } else {
            $error = 'Format file tidak didukung! Gunakan JPG, PNG, atau PDF.';
        }
    }
    
    if (empty($error)) {
        if ($order['payment_id']) {
            // Update existing payment
            $update_query = "UPDATE pembayaran SET metode_pembayaran = ?, bukti_pembayaran = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("ssi", $metode_pembayaran, $bukti_pembayaran, $order['payment_id']);
            $update_stmt->execute();
            $update_stmt->close();
        } else {
            // Create new payment record
            $insert_query = "INSERT INTO pembayaran (pemesanan_id, jumlah, metode_pembayaran, bukti_pembayaran) VALUES (?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("idss", $order_id, $order['jumlah'], $metode_pembayaran, $bukti_pembayaran);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        
        $success = 'Bukti pembayaran berhasil diupload! Menunggu verifikasi admin.';
        header('refresh:2;url=pesanan_saya.php');
    }
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Sistem Bank Sampah</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>💳 Pembayaran</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div class="grid-2">
            <div>
                <div class="card">
                    <div class="card-header">
                        <h2>Detail Pesanan</h2>
                    </div>
                    <p><strong>ID Pesanan:</strong> #<?php echo $order['id']; ?></p>
                    <p><strong>Alamat Pengambilan:</strong> <?php echo htmlspecialchars($order['alamat_pengambilan']); ?></p>
                    <p><strong>Tanggal:</strong> <?php echo date('d/m/Y', strtotime($order['tanggal_pengambilan'])); ?></p>
                    <p><strong>Waktu:</strong> <?php echo date('H:i', strtotime($order['waktu_pengambilan'])); ?></p>
                    <?php if ($order['estimasi_berat']): ?>
                        <p><strong>Estimasi Berat:</strong> <?php echo number_format($order['estimasi_berat'], 2); ?> kg</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div>
                <div class="payment-section">
                    <h2>Informasi Pembayaran</h2>
                    <div class="payment-info">
                        <p><strong>Total Pembayaran:</strong></p>
                        <h2 style="color: #2c5530; margin: 10px 0;">Rp <?php echo number_format($order['jumlah'] ?? 0, 0, ',', '.'); ?></h2>
                    </div>
                    
                    <?php if ($order['payment_status'] == 'lunas'): ?>
                        <div class="alert alert-success">
                            <strong>Pembayaran sudah lunas!</strong>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="form-group">
                                <label for="metode_pembayaran">Metode Pembayaran *</label>
                                <select id="metode_pembayaran" name="metode_pembayaran" class="form-control" required>
                                    <option value="tunai" <?php echo ($order['metode_pembayaran'] ?? 'tunai') == 'tunai' ? 'selected' : ''; ?>>Tunai (Bayar saat pengambilan)</option>
                                    <option value="transfer" <?php echo ($order['metode_pembayaran'] ?? '') == 'transfer' ? 'selected' : ''; ?>>Transfer Bank</option>
                                    <option value="e_wallet" <?php echo ($order['metode_pembayaran'] ?? '') == 'e_wallet' ? 'selected' : ''; ?>>E-Wallet (OVO, GoPay, Dana)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="bukti_pembayaran">Upload Bukti Pembayaran</label>
                                <input type="file" id="bukti_pembayaran" name="bukti_pembayaran" accept="image/*,.pdf" class="form-control">
                                <small>Format: JPG, PNG, atau PDF (Maks: 5MB)</small>
                                <?php if ($order['bukti_pembayaran']): ?>
                                    <p style="margin-top: 10px;">
                                        <strong>Bukti saat ini:</strong> 
                                        <a href="<?php echo htmlspecialchars($order['bukti_pembayaran']); ?>" target="_blank">Lihat</a>
                                    </p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="alert alert-info">
                                <strong>Catatan:</strong><br>
                                - Untuk pembayaran tunai, bukti pembayaran tidak wajib<br>
                                - Untuk transfer atau e-wallet, silakan upload bukti pembayaran<br>
                                - Pembayaran akan diverifikasi oleh admin
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-block">Simpan Pembayaran</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div style="margin-top: 20px;">
            <a href="pesanan_saya.php" class="btn btn-warning">Kembali ke Pesanan Saya</a>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>



<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';

// Handle schedule creation/update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pemesanan_id = $_POST['pemesanan_id'] ?? 0;
    $tanggal = $_POST['tanggal'] ?? '';
    $waktu = $_POST['waktu'] ?? '';
    $driver_nama = $_POST['driver_nama'] ?? '';
    $no_kendaraan = $_POST['no_kendaraan'] ?? '';
    $status = $_POST['status'] ?? 'terjadwal';
    $schedule_id = $_POST['schedule_id'] ?? 0;
    
    if (empty($tanggal) || empty($waktu)) {
        $error = 'Silakan isi tanggal dan waktu!';
    } else {
        if ($schedule_id) {
            // Update existing schedule
            $stmt = $conn->prepare("UPDATE jadwal_pengangkutan SET tanggal = ?, waktu = ?, driver_nama = ?, no_kendaraan = ?, status = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $tanggal, $waktu, $driver_nama, $no_kendaraan, $status, $schedule_id);
        } else {
            // Create new schedule
            $stmt = $conn->prepare("INSERT INTO jadwal_pengangkutan (pemesanan_id, tanggal, waktu, driver_nama, no_kendaraan, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $pemesanan_id, $tanggal, $waktu, $driver_nama, $no_kendaraan, $status);
        }
        
        if ($stmt->execute()) {
            $success = 'Jadwal berhasil disimpan!';
            // Update order status to confirmed if scheduled
            if ($status == 'terjadwal' || $status == 'berlangsung') {
                $update_order = $conn->prepare("UPDATE pemesanan_mobil SET status = 'dikonfirmasi' WHERE id = ?");
                $update_order->bind_param("i", $pemesanan_id);
                $update_order->execute();
                $update_order->close();
            }
        } else {
            $error = 'Terjadi kesalahan saat menyimpan jadwal!';
        }
        $stmt->close();
    }
}

// Get order ID from query or form
$pesanan_id = $_GET['pesanan_id'] ?? 0;
$schedule_id = $_GET['edit'] ?? 0;

// Get schedule if editing
$schedule = null;
if ($schedule_id) {
    $stmt = $conn->prepare("SELECT * FROM jadwal_pengangkutan WHERE id = ?");
    $stmt->bind_param("i", $schedule_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $schedule = $result->fetch_assoc();
        $pesanan_id = $schedule['pemesanan_id'];
    }
    $stmt->close();
}

// Get order details
$order = null;
if ($pesanan_id) {
    $stmt = $conn->prepare("SELECT pm.*, u.nama as user_nama FROM pemesanan_mobil pm JOIN users u ON pm.user_id = u.id WHERE pm.id = ?");
    $stmt->bind_param("i", $pesanan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
    }
    $stmt->close();
}

// Get all schedules
$schedules_query = "SELECT j.*, pm.id as order_id, u.nama as user_nama, pm.alamat_pengambilan 
                   FROM jadwal_pengangkutan j
                   JOIN pemesanan_mobil pm ON j.pemesanan_id = pm.id
                   JOIN users u ON pm.user_id = u.id
                   ORDER BY j.tanggal DESC, j.waktu DESC";
$schedules_result = $conn->query($schedules_query);
$schedules = [];
while ($row = $schedules_result->fetch_assoc()) {
    $schedules[] = $row;
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Jadwal Pengangkutan - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <h1>📅 Kelola Jadwal Pengangkutan</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div style="margin-bottom: 20px;">
            <a href="dashboard.php" class="btn btn-warning">Kembali ke Dashboard</a>
            <a href="kelola_pesanan.php" class="btn btn-primary">Kelola Pesanan</a>
        </div>
        
        <?php if ($order || $schedule): ?>
            <!-- Schedule Form -->
            <div class="card">
                <div class="card-header">
                    <h2><?php echo $schedule ? 'Edit' : 'Tambah'; ?> Jadwal Pengangkutan</h2>
                </div>
                
                <?php if ($order): ?>
                    <div style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                        <h3>Informasi Pesanan</h3>
                        <p><strong>Pesanan #<?php echo $order['id']; ?></strong> - <?php echo htmlspecialchars($order['user_nama']); ?></p>
                        <p><strong>Alamat:</strong> <?php echo htmlspecialchars($order['alamat_pengambilan']); ?></p>
                        <p><strong>Tanggal Request:</strong> <?php echo date('d/m/Y H:i', strtotime($order['tanggal_pengambilan'] . ' ' . $order['waktu_pengambilan'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <input type="hidden" name="pemesanan_id" value="<?php echo $pesanan_id; ?>">
                    <input type="hidden" name="schedule_id" value="<?php echo $schedule_id; ?>">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="tanggal">Tanggal Pengangkutan *</label>
                            <input type="date" id="tanggal" name="tanggal" required class="form-control" 
                                   value="<?php echo $schedule ? date('Y-m-d', strtotime($schedule['tanggal'])) : ($order ? $order['tanggal_pengambilan'] : ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="waktu">Waktu Pengangkutan *</label>
                            <input type="time" id="waktu" name="waktu" required class="form-control" 
                                   value="<?php echo $schedule ? date('H:i', strtotime($schedule['waktu'])) : ($order ? $order['waktu_pengambilan'] : ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="driver_nama">Nama Driver</label>
                            <input type="text" id="driver_nama" name="driver_nama" class="form-control" 
                                   value="<?php echo $schedule ? htmlspecialchars($schedule['driver_nama']) : ''; ?>" 
                                   placeholder="Nama driver">
                        </div>
                        
                        <div class="form-group">
                            <label for="no_kendaraan">No. Kendaraan</label>
                            <input type="text" id="no_kendaraan" name="no_kendaraan" class="form-control" 
                                   value="<?php echo $schedule ? htmlspecialchars($schedule['no_kendaraan']) : ''; ?>" 
                                   placeholder="Contoh: B 1234 ABC">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="terjadwal" <?php echo ($schedule['status'] ?? 'terjadwal') == 'terjadwal' ? 'selected' : ''; ?>>Terjadwal</option>
                            <option value="berlangsung" <?php echo ($schedule['status'] ?? '') == 'berlangsung' ? 'selected' : ''; ?>>Berlangsung</option>
                            <option value="selesai" <?php echo ($schedule['status'] ?? '') == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                            <option value="dibatalkan" <?php echo ($schedule['status'] ?? '') == 'dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                        </select>
                    </div>
                    
                    <div class="action-buttons">
                        <button type="submit" class="btn btn-primary">Simpan Jadwal</button>
                        <a href="kelola_jadwal.php" class="btn btn-warning">Batal</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
        
        <!-- Schedules List -->
        <div class="card" style="margin-top: 30px;">
            <div class="card-header">
                <h2>Daftar Jadwal Pengangkutan</h2>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pesanan</th>
                        <th>Pengguna</th>
                        <th>Tanggal/Waktu</th>
                        <th>Driver</th>
                        <th>No. Kendaraan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($schedules)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">Tidak ada jadwal</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($schedules as $sched): ?>
                            <tr>
                                <td>#<?php echo $sched['id']; ?></td>
                                <td>#<?php echo $sched['order_id']; ?></td>
                                <td><?php echo htmlspecialchars($sched['user_nama']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($sched['tanggal'] . ' ' . $sched['waktu'])); ?></td>
                                <td><?php echo htmlspecialchars($sched['driver_nama'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($sched['no_kendaraan'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo str_replace('_', '-', $sched['status']); ?>">
                                        <?php 
                                        $status_labels = [
                                            'terjadwal' => 'Terjadwal',
                                            'berlangsung' => 'Berlangsung',
                                            'selesai' => 'Selesai',
                                            'dibatalkan' => 'Dibatalkan'
                                        ];
                                        echo $status_labels[$sched['status']] ?? $sched['status'];
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?edit=<?php echo $sched['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Quick Add Schedule -->
        <div class="card" style="margin-top: 20px;">
            <div class="card-header">
                <h2>Tambah Jadwal Baru</h2>
            </div>
            <form method="GET" action="">
                <div class="form-group">
                    <label for="pesanan_id">Pilih Pesanan</label>
                    <select id="pesanan_id" name="pesanan_id" class="form-control" required>
                        <option value="">Pilih Pesanan</option>
                        <?php
                        $conn2 = getDBConnection();
                        $orders_query = "SELECT pm.id, pm.tanggal_pengambilan, pm.waktu_pengambilan, u.nama as user_nama 
                                       FROM pemesanan_mobil pm
                                       JOIN users u ON pm.user_id = u.id
                                       WHERE pm.status IN ('pending', 'dikonfirmasi')
                                       AND NOT EXISTS (SELECT 1 FROM jadwal_pengangkutan j WHERE j.pemesanan_id = pm.id)
                                       ORDER BY pm.created_at DESC";
                        $orders_result = $conn2->query($orders_query);
                        while ($ord = $orders_result->fetch_assoc()):
                        ?>
                            <option value="<?php echo $ord['id']; ?>">
                                Pesanan #<?php echo $ord['id']; ?> - <?php echo htmlspecialchars($ord['user_nama']); ?> 
                                (<?php echo date('d/m/Y', strtotime($ord['tanggal_pengambilan'])); ?>)
                            </option>
                        <?php endwhile; 
                        closeDBConnection($conn2);
                        ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Lanjutkan</button>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>


<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("UPDATE lokasi_bank_sampah SET status = 'tidak_aktif' WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $success = 'Lokasi berhasil dinonaktifkan!';
    } else {
        $error = 'Gagal menonaktifkan lokasi!';
    }
    $stmt->close();
}

// Get all locations
$locations_query = "SELECT * FROM lokasi_bank_sampah ORDER BY created_at DESC";
$locations_result = $conn->query($locations_query);
$locations = [];
while ($row = $locations_result->fetch_assoc()) {
    $locations[] = $row;
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Lokasi - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <h1>📍 Kelola Lokasi Bank Sampah</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div style="margin-bottom: 20px;">
            <a href="tambah_lokasi.php" class="btn btn-primary">+ Tambah Lokasi Baru</a>
            <a href="dashboard.php" class="btn btn-warning">Kembali ke Dashboard</a>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2>Daftar Lokasi</h2>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Alamat</th>
                        <th>Koordinat</th>
                        <th>Jam Operasional</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($locations)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center;">Tidak ada lokasi</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($locations as $location): ?>
                            <tr>
                                <td><?php echo $location['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($location['nama']); ?></strong></td>
                                <td><?php echo htmlspecialchars($location['alamat']); ?></td>
                                <td><?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?></td>
                                <td><?php echo htmlspecialchars($location['jam_operasional']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $location['status'] == 'aktif' ? 'selesai' : 'dibatalkan'; ?>">
                                        <?php echo ucfirst($location['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit_lokasi.php?id=<?php echo $location['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                        <?php if ($location['status'] == 'aktif'): ?>
                                            <a href="?delete=<?php echo $location['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menonaktifkan lokasi ini?')">Nonaktifkan</a>
                                        <?php else: ?>
                                            <a href="aktifkan_lokasi.php?id=<?php echo $location['id']; ?>" class="btn btn-sm btn-success">Aktifkan</a>
                                        <?php endif; ?>
                                    </div>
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



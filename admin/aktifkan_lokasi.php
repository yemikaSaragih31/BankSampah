<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

$conn = getDBConnection();
$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("UPDATE lokasi_bank_sampah SET status = 'aktif' WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();
closeDBConnection($conn);

header('Location: kelola_lokasi.php');
exit();
?>



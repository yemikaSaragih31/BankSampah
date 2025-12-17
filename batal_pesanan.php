<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();
$order_id = $_GET['id'] ?? 0;

// Verify order belongs to user
$check_query = "SELECT id FROM pemesanan_mobil WHERE id = ? AND user_id = ? AND status = 'pending'";
$stmt = $conn->prepare($check_query);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    // Cancel order
    $update_query = "UPDATE pemesanan_mobil SET status = 'dibatalkan' WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("i", $order_id);
    $update_stmt->execute();
    $update_stmt->close();
}

$stmt->close();
closeDBConnection($conn);

header('Location: pesanan_saya.php');
exit();
?>



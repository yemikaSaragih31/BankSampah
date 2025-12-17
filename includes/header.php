<?php
if (!isset($_SESSION)) {
    session_start();
}
?>
<header class="header">
    <div class="container">
        <div class="header-content">
            <div class="logo">
                <h1>🌱 Bank Sampah</h1>
            </div>
            <nav class="nav">
                <?php if (isLoggedIn()): ?>
                    <a href="index.php">Beranda</a>
                    <a href="pesan_mobil.php">Pesan Mobil</a>
                    <a href="pesanan_saya.php">Pesanan Saya</a>
                    <?php if (isAdmin()): ?>
                        <a href="admin/dashboard.php">Admin Panel</a>
                    <?php endif; ?>
                    <div class="user-menu">
                        <span>👤 <?php echo htmlspecialchars($_SESSION['user_nama'] ?? 'User'); ?></span>
                        <a href="logout.php" class="btn-logout">Logout</a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn-logout">Login</a>
                    <a href="register.php" class="btn-logout">Daftar</a>
                <?php endif; ?>
            </nav>
        </div>
    </div>
</header>


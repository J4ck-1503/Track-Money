<?php
// =====================================================================
//  footer.php - Phần cuối chung + thanh điều hướng dưới đáy (giống app điện thoại)
//  Biến $trang_hien_tai dùng để tô sáng mục đang mở.
// =====================================================================
$trang_hien_tai = basename($_SERVER['PHP_SELF']);

// Danh sách mục trên thanh dưới: [tên file, biểu tượng, chữ]
// Các trang chưa làm sẽ được tạo ở Bước 2 và Bước 3.
$menu = [
    ['index.php',        'bi-house',          'Tổng quan'],
    ['transactions.php', 'bi-list-ul',        'Giao dịch'],
    ['wallets.php',      'bi-wallet2',        'Ví'],
    ['categories.php',   'bi-tags',           'Danh mục'],
];
?>
</main>

<!-- Nút tròn "+" để ghi nhanh một giao dịch (Bước 3) -->
<a href="transaction_add.php" class="fab" title="Thêm giao dịch"><i class="bi bi-plus-lg"></i></a>

<!-- Thanh điều hướng dưới đáy -->
<nav class="bottom-nav">
    <div class="app-container d-flex">
        <?php foreach ($menu as $muc): ?>
            <a href="<?= $muc[0] ?>" class="<?= $trang_hien_tai === $muc[0] ? 'active' : '' ?>">
                <i class="bi <?= $muc[1] ?>"></i>
                <span><?= $muc[2] ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</nav>

<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>
